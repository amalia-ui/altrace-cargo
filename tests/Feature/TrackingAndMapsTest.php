<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrackingAndMapsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;
    protected User $customer;
    protected Carrier $carrier;
    protected Location $origin;
    protected Location $destination;
    protected Shipment $shipment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin.test@cargotrace.com',
            'role' => 'ADMIN',
            'password' => bcrypt('password123')
        ]);

        $this->operator = User::create([
            'name' => 'Operator Test',
            'email' => 'operator.test@cargotrace.com',
            'role' => 'OPERATOR',
            'password' => bcrypt('password123')
        ]);

        $this->customer = User::create([
            'name' => 'Customer Test',
            'email' => 'customer.test@cargotrace.com',
            'role' => 'CUSTOMER',
            'company_name' => 'PT Test Logistics',
            'password' => bcrypt('password123')
        ]);

        $this->carrier = Carrier::create([
            'name' => 'Samudera Oceanic Lines',
            'code' => 'SOL',
            'mode' => 'SEA',
            'contact_email' => 'contact@sol.com',
            'is_active' => true
        ]);

        $this->origin = Location::create([
            'name' => 'Tanjung Priok Port',
            'code' => 'IDTPP',
            'type' => 'PORT',
            'city' => 'Jakarta',
            'country_code' => 'ID',
            'country_name' => 'Indonesia',
            'latitude' => -6.101,
            'longitude' => 106.883
        ]);

        $this->destination = Location::create([
            'name' => 'Port of Singapore',
            'code' => 'SGSIN',
            'type' => 'PORT',
            'city' => 'Singapore',
            'country_code' => 'SG',
            'country_name' => 'Singapore',
            'latitude' => 1.290,
            'longitude' => 103.851
        ]);

        $this->shipment = Shipment::create([
            'shipment_number' => 'CT-SEA-2026-9999',
            'reference_number' => 'REF-9999',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'transport_mode' => 'SEA',
            'status' => 'IN_TRANSIT',
            'delay_status' => 'ON_TIME',
            'cargo_type' => 'ELECTRONICS',
            'notes' => 'Solar Microinverters & Batteries',
            'vehicle_identifier' => 'MV Oceanic Leader',
            'total_weight_kg' => 12500,
            'total_volume_cbm' => 38,
            'expected_departure' => now()->subDays(2),
            'actual_departure' => now()->subDays(2),
            'expected_arrival' => now()->addDays(3),
            'estimated_arrival' => now()->addDays(3),
            'current_latitude' => -2.5,
            'current_longitude' => 105.5,
            'speed_knots_or_kmh' => 22.5,
            'heading_degrees' => 335,
            'gps_source_status' => 'DEMO_MODE',
        ]);
    }

    public function test_tracking_page_is_accessible_and_renders_map(): void
    {
        $response = $this->actingAs($this->operator)
            ->get(route('tracking.index'));

        $response->assertStatus(200);
        $response->assertSee('CT-SEA-2026-9999');
        $response->assertSee('Solar Microinverters');
        $response->assertSee('tracking-radar-map');
    }

    public function test_tracking_search_filters_by_shipment_number(): void
    {
        Shipment::create([
            'shipment_number' => 'CT-AIR-2026-8888',
            'reference_number' => 'REF-8888',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'transport_mode' => 'AIR',
            'status' => 'BOOKED',
            'delay_status' => 'ON_TIME',
            'cargo_type' => 'PERISHABLE',
            'notes' => 'Vaccines',
            'vehicle_identifier' => 'Boeing 777F',
            'total_weight_kg' => 200,
            'total_volume_cbm' => 1,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDay(),
            'estimated_arrival' => now()->addDay(),
        ]);

        $response = $this->actingAs($this->operator)
            ->get(route('tracking.index', ['search' => 'CT-SEA-2026-9999']));

        $response->assertStatus(200);
        $response->assertSee('CT-SEA-2026-9999');
        $response->assertDontSee('CT-AIR-2026-8888');
    }

    public function test_tracking_show_page_renders_single_shipment_route(): void
    {
        $response = $this->actingAs($this->operator)
            ->get(route('tracking.show', $this->shipment->id));

        $response->assertStatus(200);
        $response->assertSee('CT-SEA-2026-9999');
        $response->assertSee('shipment-detail-map');
        $response->assertSee('Kirim Posisi GPS Saya');
    }

    public function test_shipments_directory_has_view_tracking_button(): void
    {
        $response = $this->actingAs($this->operator)
            ->get(route('shipments.index'));

        $response->assertStatus(200);
        $response->assertSee('CT-SEA-2026-9999');
        $response->assertSee(route('tracking.index', ['selected_id' => $this->shipment->id]));
    }

    public function test_tracking_page_supports_bilingual_navigation(): void
    {
        // Indonesian default
        $response = $this->actingAs($this->operator)
            ->withSession(['locale' => 'id'])
            ->get(route('tracking.index'));
        $response->assertSee('Pelacakan &amp; Peta', false);

        // Switch to English
        $responseEn = $this->actingAs($this->operator)
            ->withSession(['locale' => 'en'])
            ->get(route('tracking.index'));
        $responseEn->assertSee('Tracking &amp; Maps', false);
    }
}
