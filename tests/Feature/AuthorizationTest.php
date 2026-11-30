<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;
    protected User $customer1;
    protected User $customer2;
    protected Shipment $shipmentCust1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'role' => 'ADMIN',
        ]);

        $this->operator = User::create([
            'name' => 'Operator User',
            'email' => 'op@test.com',
            'password' => bcrypt('password'),
            'role' => 'OPERATOR',
        ]);

        $this->customer1 = User::create([
            'name' => 'Customer One',
            'email' => 'c1@test.com',
            'password' => bcrypt('password'),
            'role' => 'CUSTOMER',
        ]);

        $this->customer2 = User::create([
            'name' => 'Customer Two',
            'email' => 'c2@test.com',
            'password' => bcrypt('password'),
            'role' => 'CUSTOMER',
        ]);

        $loc1 = Location::create([
            'code' => 'L1', 'name' => 'Port 1', 'type' => 'PORT',
            'country_code' => 'ID', 'country_name' => 'ID', 'city' => 'Jakarta',
            'latitude' => -6.1, 'longitude' => 106.8, 'operational_status' => 'ACTIVE'
        ]);

        $loc2 = Location::create([
            'code' => 'L2', 'name' => 'Port 2', 'type' => 'PORT',
            'country_code' => 'SG', 'country_name' => 'SG', 'city' => 'Singapore',
            'latitude' => 1.3, 'longitude' => 103.8, 'operational_status' => 'ACTIVE'
        ]);

        $carrier = Carrier::create([
            'code' => 'CAR-01', 'name' => 'Carrier Test', 'mode' => 'SEA', 'is_active' => true
        ]);

        $this->shipmentCust1 = Shipment::create([
            'shipment_number' => 'CT-TEST-001',
            'customer_id' => $this->customer1->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $loc1->id,
            'destination_location_id' => $loc2->id,
            'transport_mode' => 'SEA',
            'cargo_type' => 'CONTAINER',
            'vehicle_identifier' => 'MV Test Vessel',
            'total_weight_kg' => 10000,
            'total_volume_cbm' => 40,
            'status' => 'IN_TRANSIT',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(3),
        ]);
    }

    public function test_customer_can_view_own_shipment(): void
    {
        $response = $this->actingAs($this->customer1)->get('/shipments/' . $this->shipmentCust1->id);
        $response->assertStatus(200);
        $response->assertSee('CT-TEST-001');
    }

    public function test_customer_cannot_view_other_customer_shipment(): void
    {
        $response = $this->actingAs($this->customer2)->get('/shipments/' . $this->shipmentCust1->id);
        $response->assertStatus(403);
    }

    public function test_customer_cannot_access_create_shipment_page(): void
    {
        $response = $this->actingAs($this->customer1)->get('/shipments-create');
        $response->assertStatus(403);
    }

    public function test_operator_cannot_delete_shipment(): void
    {
        $response = $this->actingAs($this->operator)->delete('/shipments/' . $this->shipmentCust1->id);
        $response->assertStatus(403);
        $this->assertDatabaseHas('shipments', ['id' => $this->shipmentCust1->id]);
    }

    public function test_admin_can_delete_shipment(): void
    {
        $response = $this->actingAs($this->admin)->delete('/shipments/' . $this->shipmentCust1->id);
        $response->assertRedirect('/shipments');
        $this->assertDatabaseMissing('shipments', ['id' => $this->shipmentCust1->id]);
    }

    public function test_only_admin_can_view_audit_logs(): void
    {
        // Customer forbidden
        $resCust = $this->actingAs($this->customer1)->get('/audit-logs');
        $resCust->assertStatus(403);

        // Operator forbidden
        $resOp = $this->actingAs($this->operator)->get('/audit-logs');
        $resOp->assertStatus(403);

        // Admin allowed
        $resAdmin = $this->actingAs($this->admin)->get('/audit-logs');
        $resAdmin->assertStatus(200);
    }

    public function test_customer_cannot_access_sla_reports(): void
    {
        // Customer forbidden from reports & export
        $this->actingAs($this->customer1)->get('/reports')->assertStatus(403);
        $this->actingAs($this->customer1)->get('/reports/export')->assertStatus(403);

        // Operator allowed
        $this->actingAs($this->operator)->get('/reports')->assertStatus(200);

        // Admin allowed
        $this->actingAs($this->admin)->get('/reports')->assertStatus(200);
    }

    public function test_customer_cannot_access_carrier_or_location_registries(): void
    {
        // Customer forbidden
        $this->actingAs($this->customer1)->get('/carriers')->assertStatus(403);
        $this->actingAs($this->customer1)->get('/locations')->assertStatus(403);

        // Operator allowed to view operational hubs & carriers
        $this->actingAs($this->operator)->get('/carriers')->assertStatus(200);
        $this->actingAs($this->operator)->get('/locations')->assertStatus(200);

        // Admin allowed
        $this->actingAs($this->admin)->get('/carriers')->assertStatus(200);
        $this->actingAs($this->admin)->get('/locations')->assertStatus(200);
    }

    public function test_only_admin_can_manage_carriers_and_locations(): void
    {
        // Operator cannot store carrier or location
        $this->actingAs($this->operator)->post('/carriers', [
            'code' => 'CAR-NEW',
            'name' => 'New Carrier',
            'mode' => 'SEA',
        ])->assertStatus(403);

        $this->actingAs($this->operator)->post('/locations', [
            'code' => 'LOC-NEW',
            'name' => 'New Hub',
            'type' => 'PORT',
            'country_code' => 'NL',
            'country_name' => 'Netherlands',
            'city' => 'Rotterdam',
            'latitude' => 51.92,
            'longitude' => 4.47,
            'operational_status' => 'ACTIVE',
        ])->assertStatus(403);

        // Admin can store carrier and location
        $resCarrier = $this->actingAs($this->admin)->post('/carriers', [
            'code' => 'CAR-NEW',
            'name' => 'New Carrier',
            'mode' => 'SEA',
        ]);
        $resCarrier->assertRedirect('/carriers');
        $this->assertDatabaseHas('carriers', ['code' => 'CAR-NEW']);

        $resLoc = $this->actingAs($this->admin)->post('/locations', [
            'code' => 'LOC-NEW',
            'name' => 'New Hub',
            'type' => 'PORT',
            'country_code' => 'NL',
            'country_name' => 'Netherlands',
            'city' => 'Rotterdam',
            'latitude' => 51.92,
            'longitude' => 4.47,
            'operational_status' => 'ACTIVE',
        ]);
        $resLoc->assertRedirect('/locations');
        $this->assertDatabaseHas('locations', ['code' => 'LOC-NEW']);
    }

    public function test_only_admin_can_update_system_configuration(): void
    {
        $payload = [
            'low_hours' => 8,
            'medium_hours' => 24,
            'critical_hours' => 48,
            'default_mode' => 'SEA',
            'refresh_interval_seconds' => 10,
        ];

        // Customer forbidden
        $this->actingAs($this->customer1)->post('/settings/system', $payload)->assertStatus(403);

        // Operator forbidden
        $this->actingAs($this->operator)->post('/settings/system', $payload)->assertStatus(403);

        // Admin allowed
        $res = $this->actingAs($this->admin)->post('/settings/system', $payload);
        $res->assertRedirect('/settings');
        $this->assertEquals(8, session('system_settings.thresholds.low_hours'));
    }

    public function test_operator_can_add_tracking_event_while_customer_cannot(): void
    {
        $payload = [
            'location_name' => 'Checkpoint Alpha',
            'event_type' => 'CHECKPOINT',
            'description' => 'Container cleared inspection',
            'latitude' => -5.2,
            'longitude' => 105.1,
        ];

        // Customer forbidden
        $this->actingAs($this->customer1)->post('/shipments/' . $this->shipmentCust1->id . '/tracking', $payload)
            ->assertStatus(403);

        // Operator allowed
        $res = $this->actingAs($this->operator)->post('/shipments/' . $this->shipmentCust1->id . '/tracking', $payload);
        $res->assertRedirect('/shipments/' . $this->shipmentCust1->id);
        $this->assertDatabaseHas('tracking_events', [
            'shipment_id' => $this->shipmentCust1->id,
            'description' => 'Container cleared inspection',
        ]);
    }

    public function test_operator_can_manage_exceptions_while_customer_cannot(): void
    {
        $payload = [
            'exception_type' => 'PORT_CONGESTION',
            'severity' => 'MEDIUM',
            'title' => 'Dermaga Padat',
            'description' => 'Antrian kapal memanjang di dermaga',
            'additional_delay_hours' => 12,
        ];

        // Customer forbidden
        $this->actingAs($this->customer1)->post('/shipments/' . $this->shipmentCust1->id . '/exceptions', $payload)
            ->assertStatus(403);

        // Operator allowed
        $res = $this->actingAs($this->operator)->post('/shipments/' . $this->shipmentCust1->id . '/exceptions', $payload);
        $res->assertRedirect('/shipments/' . $this->shipmentCust1->id);
        $this->assertDatabaseHas('shipment_exceptions', [
            'shipment_id' => $this->shipmentCust1->id,
            'title' => 'Dermaga Padat',
        ]);
    }

    public function test_customer_shipments_list_only_shows_own_shipments(): void
    {
        // Create shipment for customer 2
        $shipmentCust2 = Shipment::create([
            'shipment_number' => 'CT-TEST-002',
            'customer_id' => $this->customer2->id,
            'carrier_id' => $this->shipmentCust1->carrier_id,
            'origin_location_id' => $this->shipmentCust1->origin_location_id,
            'destination_location_id' => $this->shipmentCust1->destination_location_id,
            'transport_mode' => 'AIR',
            'cargo_type' => 'ELECTRONICS',
            'vehicle_identifier' => 'Air Cargo Flight 99',
            'total_weight_kg' => 500,
            'total_volume_cbm' => 5,
            'status' => 'IN_TRANSIT',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(1),
        ]);

        // Customer 1 sees CT-TEST-001, does not see CT-TEST-002
        $resCust1 = $this->actingAs($this->customer1)->get('/shipments');
        $resCust1->assertStatus(200);
        $resCust1->assertSee('CT-TEST-001');
        $resCust1->assertDontSee('CT-TEST-002');

        // Customer 2 sees CT-TEST-002, does not see CT-TEST-001
        $resCust2 = $this->actingAs($this->customer2)->get('/shipments');
        $resCust2->assertStatus(200);
        $resCust2->assertSee('CT-TEST-002');
        $resCust2->assertDontSee('CT-TEST-001');

        // Operator sees both
        $resOp = $this->actingAs($this->operator)->get('/shipments');
        $resOp->assertStatus(200);
        $resOp->assertSee('CT-TEST-001');
        $resOp->assertSee('CT-TEST-002');

        // Admin sees both
        $resAdmin = $this->actingAs($this->admin)->get('/shipments');
        $resAdmin->assertStatus(200);
        $resAdmin->assertSee('CT-TEST-001');
        $resAdmin->assertSee('CT-TEST-002');
    }

    public function test_tracking_single_shipment_authorization(): void
    {
        // Customer 1 can track own shipment
        $resCust1 = $this->actingAs($this->customer1)->get('/tracking/' . $this->shipmentCust1->id);
        $resCust1->assertStatus(200);

        // Customer 2 forbidden from tracking Customer 1 shipment
        $resCust2 = $this->actingAs($this->customer2)->get('/tracking/' . $this->shipmentCust1->id);
        $resCust2->assertStatus(403);
    }
}
