<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveGpsTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;
    protected User $customer;
    protected User $otherCustomer;
    protected Shipment $shipment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::create([
            'name' => 'Operator Test',
            'email' => 'op@test.com',
            'password' => bcrypt('password'),
            'role' => 'OPERATOR',
        ]);

        $this->customer = User::create([
            'name' => 'Customer Test',
            'email' => 'cust@test.com',
            'password' => bcrypt('password'),
            'role' => 'CUSTOMER',
        ]);

        $this->otherCustomer = User::create([
            'name' => 'Other Customer',
            'email' => 'other@test.com',
            'password' => bcrypt('password'),
            'role' => 'CUSTOMER',
        ]);

        $locOrigin = Location::create([
            'code' => 'TEST-JKT',
            'name' => 'Jakarta Hub',
            'type' => 'PORT',
            'country_code' => 'ID',
            'country_name' => 'Indonesia',
            'city' => 'Jakarta',
            'latitude' => -6.1,
            'longitude' => 106.8,
            'operational_status' => 'ACTIVE',
        ]);

        $locDest = Location::create([
            'code' => 'TEST-SGP',
            'name' => 'Singapore Hub',
            'type' => 'PORT',
            'country_code' => 'SG',
            'country_name' => 'Singapore',
            'city' => 'Singapore',
            'latitude' => 1.3,
            'longitude' => 103.8,
            'operational_status' => 'ACTIVE',
        ]);

        $carrier = Carrier::create([
            'code' => 'TEST-CAR',
            'name' => 'Test Line',
            'mode' => 'SEA',
            'is_active' => true,
        ]);

        $this->shipment = Shipment::create([
            'shipment_number' => 'CT-TEST-LIVE-01',
            'customer_id' => $this->customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $locOrigin->id,
            'destination_location_id' => $locDest->id,
            'transport_mode' => 'SEA',
            'cargo_type' => 'CONTAINER',
            'vehicle_identifier' => 'MV Oceanic Pioneer',
            'mmsi_number' => '525999001',
            'total_weight_kg' => 10000,
            'total_volume_cbm' => 40,
            'status' => 'IN_TRANSIT',
            'expected_departure' => now()->subDay(),
            'expected_arrival' => now()->addDays(3),
            'gps_source_status' => 'DEMO_MODE',
        ]);
    }

    public function test_driver_can_post_live_gps_ping_and_activate_actual_status(): void
    {
        $response = $this->actingAs($this->operator)
            ->postJson(route('shipments.live-gps', $this->shipment->id), [
                'latitude' => -5.421,
                'longitude' => 105.289,
                'speed' => 45.5,
                'heading' => 180,
                'accuracy' => 8.2,
                'device_name' => 'Test Mobile Driver Browser',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'gps_status' => 'GPS_ACTUAL',
                'latitude' => -5.421,
                'longitude' => 105.289,
            ]);

        $this->shipment->refresh();
        $this->assertEquals('GPS_ACTUAL', $this->shipment->gps_source_status);
        $this->assertEquals(-5.421, (float) $this->shipment->current_latitude);
        $this->assertEquals(105.289, (float) $this->shipment->current_longitude);
        $this->assertEquals(45.5, (float) $this->shipment->speed_knots_or_kmh);

        $this->assertDatabaseHas('tracking_events', [
            'shipment_id' => $this->shipment->id,
            'latitude' => -5.421,
            'longitude' => 105.289,
        ]);
    }

    public function test_unauthorized_customer_cannot_update_gps_of_other_customer(): void
    {
        $response = $this->actingAs($this->otherCustomer)
            ->postJson(route('shipments.live-gps', $this->shipment->id), [
                'latitude' => -5.0,
                'longitude' => 105.0,
            ]);

        $response->assertStatus(403);
    }

    public function test_ais_marine_telemetry_ingestion_updates_shipment(): void
    {
        $response = $this->postJson('/api/tracking/ais-ingest', [
            'mmsi' => '525999001',
            'latitude' => 1.15,
            'longitude' => 103.95,
            'sog_knots' => 16.8,
            'cog_degrees' => 45,
            'vessel_name' => 'MV Oceanic Pioneer',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'mmsi' => '525999001',
            ]);

        $this->shipment->refresh();
        $this->assertEquals('GPS_ACTUAL', $this->shipment->gps_source_status);
        $this->assertEquals(1.15, (float) $this->shipment->current_latitude);
        $this->assertEquals(103.95, (float) $this->shipment->current_longitude);
        $this->assertEquals(16.8, (float) $this->shipment->speed_knots_or_kmh);
    }

    public function test_adsb_telemetry_ingestion_updates_flight(): void
    {
        $this->shipment->update([
            'transport_mode' => 'AIR',
            'flight_icao24' => '7c9999',
            'vehicle_identifier' => 'Boeing 747 Freighter',
        ]);

        $response = $this->postJson('/api/tracking/adsb-ingest', [
            'icao24' => '7c9999',
            'latitude' => -2.5,
            'longitude' => 108.0,
            'altitude_feet' => 36000,
            'velocity_kmh' => 890,
            'true_track_degrees' => 15,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'icao24' => '7c9999',
                'altitude_feet' => 36000,
            ]);

        $this->shipment->refresh();
        $this->assertEquals('GPS_ACTUAL', $this->shipment->gps_source_status);
        $this->assertEquals(-2.5, (float) $this->shipment->current_latitude);
        $this->assertEquals(36000, (int) $this->shipment->altitude_feet);
    }

    public function test_iot_gps_ping_webhook_updates_shipment(): void
    {
        $response = $this->postJson('/api/tracking/gps-ping', [
            'shipment_number' => $this->shipment->shipment_number,
            'device_id' => 'GPS-TELTONIKA-FMB920',
            'latitude' => 1.28,
            'longitude' => 103.85,
            'speed' => 22.4,
            'heading' => 88,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->shipment->refresh();
        $this->assertEquals('GPS_ACTUAL', $this->shipment->gps_source_status);
        $this->assertEquals(1.28, (float) $this->shipment->current_latitude);
        $this->assertEquals(103.85, (float) $this->shipment->current_longitude);
        $this->assertEquals(22.4, (float) $this->shipment->speed_knots_or_kmh);
    }
}
