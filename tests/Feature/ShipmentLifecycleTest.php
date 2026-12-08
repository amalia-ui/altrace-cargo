<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class ShipmentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;
    protected User $customer;
    protected Location $origin;
    protected Location $dest;
    protected Carrier $carrier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::create([
            'name' => 'Operator Test',
            'email' => 'op@cargotrace.com',
            'password' => bcrypt('password'),
            'role' => 'OPERATOR',
        ]);

        $this->customer = User::create([
            'name' => 'Customer Test',
            'email' => 'cust@cargotrace.com',
            'password' => bcrypt('password'),
            'role' => 'CUSTOMER',
        ]);

        $this->origin = Location::create([
            'code' => 'ORIGIN-01',
            'name' => 'Origin Port',
            'type' => 'PORT',
            'country_code' => 'ID',
            'country_name' => 'Indonesia',
            'city' => 'Jakarta',
            'latitude' => -6.1,
            'longitude' => 106.8,
            'operational_status' => 'ACTIVE',
        ]);

        $this->dest = Location::create([
            'code' => 'DEST-01',
            'name' => 'Destination Port',
            'type' => 'PORT',
            'country_code' => 'NL',
            'country_name' => 'Netherlands',
            'city' => 'Rotterdam',
            'latitude' => 51.9,
            'longitude' => 4.1,
            'operational_status' => 'ACTIVE',
        ]);

        $this->carrier = Carrier::create([
            'code' => 'TEST-LINE',
            'name' => 'Test Ocean Line',
            'mode' => 'SEA',
            'is_active' => true,
        ]);
    }

    public function test_operator_can_create_shipment(): void
    {
        $service = app(ShipmentService::class);

        $shipment = $service->createShipment([
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->dest->id,
            'transport_mode' => 'SEA',
            'cargo_type' => 'CONTAINER',
            'vehicle_identifier' => 'Kapal Test Voyager',
            'total_weight_kg' => 50000,
            'total_volume_cbm' => 120,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(10),
        ], $this->operator);

        $this->assertDatabaseHas('shipments', [
            'id' => $shipment->id,
            'status' => 'CREATED',
            'customer_id' => $this->customer->id,
        ]);

        $this->assertDatabaseHas('tracking_events', [
            'shipment_id' => $shipment->id,
            'status' => 'CREATED',
        ]);
    }

    public function test_valid_status_transition_sequence(): void
    {
        $service = app(ShipmentService::class);

        $shipment = $service->createShipment([
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->dest->id,
            'transport_mode' => 'SEA',
            'cargo_type' => 'CONTAINER',
            'vehicle_identifier' => 'Kapal Test Voyager',
            'total_weight_kg' => 50000,
            'total_volume_cbm' => 120,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(10),
        ], $this->operator);

        // Sequence: CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED
        $service->transitionStatus($shipment, 'BOOKED', [], $this->operator);
        $this->assertEquals('BOOKED', $shipment->fresh()->status);

        $service->transitionStatus($shipment, 'PICKED_UP', [], $this->operator);
        $this->assertEquals('PICKED_UP', $shipment->fresh()->status);

        $service->transitionStatus($shipment, 'IN_TRANSIT', [], $this->operator);
        $this->assertEquals('IN_TRANSIT', $shipment->fresh()->status);

        $service->transitionStatus($shipment, 'DELIVERED', [], $this->operator);
        $this->assertEquals('DELIVERED', $shipment->fresh()->status);
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        $service = app(ShipmentService::class);

        $shipment = $service->createShipment([
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->dest->id,
            'transport_mode' => 'SEA',
            'cargo_type' => 'CONTAINER',
            'vehicle_identifier' => 'Kapal Test Voyager',
            'total_weight_kg' => 50000,
            'total_volume_cbm' => 120,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(10),
        ], $this->operator);

        // Direct CREATED -> DELIVERED is strictly prohibited
        $this->expectException(InvalidArgumentException::class);
        $service->transitionStatus($shipment, 'DELIVERED', [], $this->operator);
    }

    public function test_delivered_status_is_terminal_and_cannot_revert(): void
    {
        $service = app(ShipmentService::class);

        $shipment = $service->createShipment([
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->dest->id,
            'transport_mode' => 'SEA',
            'cargo_type' => 'CONTAINER',
            'vehicle_identifier' => 'Kapal Test Voyager',
            'total_weight_kg' => 50000,
            'total_volume_cbm' => 120,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(10),
        ], $this->operator);

        $service->transitionStatus($shipment, 'BOOKED', [], $this->operator);
        $service->transitionStatus($shipment, 'PICKED_UP', [], $this->operator);
        $service->transitionStatus($shipment, 'IN_TRANSIT', [], $this->operator);
        $service->transitionStatus($shipment, 'DELIVERED', [], $this->operator);

        // DELIVERED -> IN_TRANSIT must throw exception
        $this->expectException(InvalidArgumentException::class);
        $service->transitionStatus($shipment, 'IN_TRANSIT', [], $this->operator);
    }

    public function test_adding_tracking_event_updates_shipment_position_and_history(): void
    {
        $shipmentService = app(ShipmentService::class);
        $trackingService = app(TrackingService::class);

        $shipment = $shipmentService->createShipment([
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->dest->id,
            'transport_mode' => 'SEA',
            'cargo_type' => 'CONTAINER',
            'vehicle_identifier' => 'Kapal Test Voyager',
            'total_weight_kg' => 50000,
            'total_volume_cbm' => 120,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(10),
        ], $this->operator);

        $event = $trackingService->addEvent($shipment, [
            'event_type' => 'CHECKPOINT',
            'location_name' => 'Malacca Strait Sea Lane',
            'latitude' => 3.5,
            'longitude' => 100.2,
            'description' => 'Vessel passing southern Malacca strait waypoint.',
        ], $this->operator);

        $this->assertDatabaseHas('tracking_events', [
            'id' => $event->id,
            'location_name' => 'Malacca Strait Sea Lane',
        ]);

        $fresh = $shipment->fresh();
        $this->assertEquals(3.5, $fresh->current_latitude);
        $this->assertEquals(100.2, $fresh->current_longitude);
    }

    public function test_operator_can_view_shipment_detail_page(): void
    {
        $shipment = app(ShipmentService::class)->createShipment([
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->dest->id,
            'transport_mode' => 'SEA',
            'cargo_type' => 'CONTAINER',
            'vehicle_identifier' => 'Kapal Test View',
            'total_weight_kg' => 10000,
            'total_volume_cbm' => 40,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(5),
        ], $this->operator);

        $response = $this->actingAs($this->operator)->get(route('shipments.show', $shipment->id));
        $response->assertStatus(200);
        $response->assertSee($shipment->shipment_number);
    }

    public function test_operator_can_advance_status_via_transition_route(): void
    {
        $shipment = app(ShipmentService::class)->createShipment([
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->dest->id,
            'transport_mode' => 'SEA',
            'cargo_type' => 'CONTAINER',
            'vehicle_identifier' => 'Kapal Test Transition',
            'total_weight_kg' => 10000,
            'total_volume_cbm' => 40,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(5),
        ], $this->operator);

        $this->assertEquals('CREATED', $shipment->status);

        $response = $this->actingAs($this->operator)
            ->post(route('shipments.transition', $shipment->id), [
                'status' => 'BOOKED',
                'notes' => 'Booking confirmed by harbor authority.',
            ]);

        $response->assertRedirect(route('shipments.show', $shipment->id));
        $this->assertEquals('BOOKED', $shipment->fresh()->status);
    }

    public function test_dashboard_supports_time_filters_6h_and_24h(): void
    {
        $responseAll = $this->actingAs($this->operator)->get('/dashboard?time_filter=all');
        $responseAll->assertStatus(200);
        $responseAll->assertSee('Semua');
        $responseAll->assertSee('6 Jam');
        $responseAll->assertSee('24 Jam');

        $response6h = $this->actingAs($this->operator)->get('/dashboard?time_filter=6h');
        $response6h->assertStatus(200);

        $response24h = $this->actingAs($this->operator)->get('/dashboard?time_filter=24h');
        $response24h->assertStatus(200);
    }

    public function test_shipment_creation_sends_bell_notifications_to_customer_and_operators(): void
    {
        $service = app(ShipmentService::class);
        $shipment = $service->createShipment([
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->dest->id,
            'transport_mode' => 'AIR',
            'cargo_type' => 'ELECTRONICS',
            'vehicle_identifier' => 'Freighter B777F',
            'total_weight_kg' => 5000,
            'total_volume_cbm' => 15,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(2),
        ], $this->operator);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->customer->id,
            'shipment_id' => $shipment->id,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->operator->id,
            'shipment_id' => $shipment->id,
        ]);

        $custDash = $this->actingAs($this->customer)->get('/dashboard');
        $custDash->assertStatus(200);
        $custDash->assertSee("Shipment Created: {$shipment->shipment_number}");

        $opDash = $this->actingAs($this->operator)->get('/dashboard');
        $opDash->assertStatus(200);
        $opDash->assertSee("Shipment Created: {$shipment->shipment_number}");
    }
}
