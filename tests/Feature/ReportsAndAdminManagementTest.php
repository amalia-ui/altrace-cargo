<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsAndAdminManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $customer;
    protected Carrier $carrier;
    protected Location $origin;
    protected Location $destination;
    protected Shipment $shipment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Controller',
            'email' => 'admin.test@cargotrace.com',
            'password' => bcrypt('password123'),
            'role' => 'ADMIN',
            'company_name' => 'Control Tower HQ',
        ]);

        $this->customer = User::create([
            'name' => 'Customer Merchant',
            'email' => 'customer.test@cargotrace.com',
            'password' => bcrypt('password123'),
            'role' => 'CUSTOMER',
            'company_name' => 'Merchant Logistics Ltd',
        ]);

        $this->carrier = Carrier::create([
            'name' => 'Maersk Line Test',
            'code' => 'MSKTEST',
            'mode' => 'SEA',
            'is_active' => true,
        ]);

        $this->origin = Location::create([
            'code' => 'IDTPK',
            'name' => 'Tanjung Priok Test',
            'type' => 'PORT',
            'country_code' => 'ID',
            'country_name' => 'Indonesia',
            'city' => 'Jakarta',
            'latitude' => -6.10,
            'longitude' => 106.88,
            'operational_status' => 'ACTIVE',
        ]);

        $this->destination = Location::create([
            'code' => 'SGSIN',
            'name' => 'Port of Singapore Test',
            'type' => 'PORT',
            'country_code' => 'SG',
            'country_name' => 'Singapore',
            'city' => 'Singapore',
            'latitude' => 1.26,
            'longitude' => 103.82,
            'operational_status' => 'ACTIVE',
        ]);

        $this->shipment = Shipment::create([
            'shipment_number' => 'CT-SEA-TEST-001',
            'reference_number' => 'REF-TEST-001',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'status' => 'IN_TRANSIT',
            'delay_status' => 'ON_TIME',
            'transport_mode' => 'SEA',
            'cargo_type' => 'CONTAINER',
            'vehicle_identifier' => 'MV OCEAN GUARDIAN',
            'total_weight_kg' => 15000.0,
            'total_volume_cbm' => 45.0,
            'expected_departure' => now()->subDays(2),
            'expected_arrival' => now()->addDays(3),
        ]);
    }

    public function test_shipments_csv_export_returns_streamed_csv(): void
    {
        $response = $this->actingAs($this->admin)->get('/shipments/export');

        $response->assertStatus(200);
        $this->assertTrue(str_contains($response->headers->get('content-type'), 'text/csv'));
        $this->assertTrue(str_contains($response->headers->get('content-disposition'), 'attachment; filename='));

        $content = $response->streamedContent();
        $this->assertStringContainsString('Shipment Number', $content);
        $this->assertStringContainsString('CT-SEA-TEST-001', $content);
    }

    public function test_reports_page_accessible_and_computes_sla(): void
    {
        $response = $this->actingAs($this->admin)->get('/reports?period=30');

        $response->assertStatus(200);
        $response->assertSee('Executive Intelligence');
        $response->assertSee('SLA Compliance Rate');
        $response->assertSee('Maersk Line Test');
    }

    public function test_reports_csv_export_returns_scorecard(): void
    {
        $response = $this->actingAs($this->admin)->get('/reports/export?period=30');

        $response->assertStatus(200);
        $this->assertTrue(str_contains($response->headers->get('content-type'), 'text/csv'));
        $content = $response->streamedContent();
        $this->assertStringContainsString('ALTRACE CARGO LOGISTICS INTELLIGENCE', $content);
        $this->assertStringContainsString('Maersk Line Test', $content);
    }

    public function test_admin_can_manage_users_while_customer_is_forbidden(): void
    {
        // Customer cannot access users
        $forbiddenResponse = $this->actingAs($this->customer)->get('/users');
        $forbiddenResponse->assertStatus(403);

        // Admin can access users
        $adminResponse = $this->actingAs($this->admin)->get('/users');
        $adminResponse->assertStatus(200);
        $adminResponse->assertSee('Manajemen Pengguna');

        // Admin can create new user
        $createResponse = $this->actingAs($this->admin)->post('/users', [
            'name' => 'Operator Baru',
            'email' => 'operator.baru@cargotrace.com',
            'role' => 'OPERATOR',
            'company_name' => 'PT Terminal Peti Kemas',
            'password' => 'secret123',
        ]);
        $createResponse->assertRedirect('/users');
        $this->assertDatabaseHas('users', ['email' => 'operator.baru@cargotrace.com']);
    }

    public function test_settings_page_and_configuration_updates(): void
    {
        $response = $this->actingAs($this->admin)->get('/settings');
        $response->assertStatus(200);
        $response->assertSee('Pengaturan Akun');

        // Update profile
        $profileResponse = $this->actingAs($this->admin)->post('/settings/profile', [
            'name' => 'Admin Controller Updated',
            'email' => 'admin.test@cargotrace.com',
            'company_name' => 'Global Logistics HQ',
        ]);
        $profileResponse->assertRedirect('/settings');
        $this->assertDatabaseHas('users', ['name' => 'Admin Controller Updated']);

        // Update system thresholds
        $sysResponse = $this->actingAs($this->admin)->post('/settings/system', [
            'low_hours' => 8,
            'medium_hours' => 24,
            'critical_hours' => 72,
            'default_mode' => 'SEA',
            'refresh_interval_seconds' => 10,
            'enable_weather_monitoring' => 1,
        ]);
        $sysResponse->assertRedirect('/settings');
        $this->assertEquals(8, session('system_settings.thresholds.low_hours'));
    }
}
