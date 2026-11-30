<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiEndpointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_register_and_login_returns_sanctum_token(): void
    {
        // Register
        $regResponse = $this->postJson('/api/register', [
            'name' => 'API Customer',
            'email' => 'api_cust@cargotrace.com',
            'password' => 'secret12345',
            'company_name' => 'Global Freight Corp',
            'phone' => '+62 812 9999 8888',
        ]);

        $regResponse->assertStatus(201)
            ->assertJsonStructure(['success', 'message', 'token', 'user']);

        // Login
        $loginResponse = $this->postJson('/api/login', [
            'email' => 'api_cust@cargotrace.com',
            'password' => 'secret12345',
        ]);

        $loginResponse->assertStatus(200)
            ->assertJsonStructure(['success', 'token', 'user']);
    }

    public function test_api_shipments_list_requires_authentication(): void
    {
        $response = $this->getJson('/api/shipments');
        $response->assertStatus(401);
    }

    public function test_api_authenticated_user_can_fetch_shipments(): void
    {
        $user = User::create([
            'name' => 'API Tester',
            'email' => 'apitester@cargotrace.com',
            'password' => bcrypt('password'),
            'role' => 'ADMIN',
        ]);

        $loc1 = Location::create([
            'code' => 'APILOC1', 'name' => 'Port One', 'type' => 'PORT',
            'country_code' => 'ID', 'country_name' => 'Indonesia', 'city' => 'Jakarta',
            'latitude' => -6.1, 'longitude' => 106.8, 'operational_status' => 'ACTIVE'
        ]);

        $loc2 = Location::create([
            'code' => 'APILOC2', 'name' => 'Port Two', 'type' => 'PORT',
            'country_code' => 'NL', 'country_name' => 'Netherlands', 'city' => 'Rotterdam',
            'latitude' => 51.9, 'longitude' => 4.1, 'operational_status' => 'ACTIVE'
        ]);

        $carrier = Carrier::create([
            'code' => 'API-LINE', 'name' => 'API Shipping', 'mode' => 'SEA', 'is_active' => true
        ]);

        Shipment::create([
            'shipment_number' => 'CT-API-001',
            'customer_id' => $user->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $loc1->id,
            'destination_location_id' => $loc2->id,
            'transport_mode' => 'SEA',
            'cargo_type' => 'CONTAINER',
            'vehicle_identifier' => 'MV API Star',
            'total_weight_kg' => 20000,
            'total_volume_cbm' => 50,
            'status' => 'IN_TRANSIT',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(5),
        ]);

        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/shipments');

        $response->assertStatus(200)
            ->assertJsonStructure(['success', 'data', 'pagination'])
            ->assertJsonPath('data.0.shipment_number', 'CT-API-001');
    }

    public function test_api_external_weather_endpoint_returns_json(): void
    {
        $response = $this->getJson('/api/external/weather?lat=-6.1&lon=106.8');
        $response->assertStatus(200)
            ->assertJsonStructure(['success', 'query', 'weather', 'disclaimer']);
    }
}
