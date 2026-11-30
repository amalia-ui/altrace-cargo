<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_locale_is_indonesian(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Masuk Akun');
        $response->assertSee('ID');
        $response->assertSee('EN');
    }

    public function test_user_can_switch_locale_to_english(): void
    {
        $response = $this->get('/set-locale/en');
        $response->assertSessionHas('locale', 'en');

        $user = User::create([
            'name' => 'Admin Vance',
            'email' => 'admin@cargotrace.com',
            'password' => bcrypt('password123'),
            'role' => 'ADMIN',
        ]);

        $dashboardResponse = $this->actingAs($user)
            ->withSession(['locale' => 'en'])
            ->get('/dashboard');

        $dashboardResponse->assertStatus(200);
        $dashboardResponse->assertSee('Continental Supply Chain Radar');
        $dashboardResponse->assertSee('ALL ROUTES');
    }

    public function test_user_can_switch_locale_back_to_indonesian(): void
    {
        $response = $this->get('/set-locale/id');
        $response->assertSessionHas('locale', 'id');

        $user = User::create([
            'name' => 'Admin Vance',
            'email' => 'admin@cargotrace.com',
            'password' => bcrypt('password123'),
            'role' => 'ADMIN',
        ]);

        $dashboardResponse = $this->actingAs($user)
            ->withSession(['locale' => 'id'])
            ->get('/dashboard');

        $dashboardResponse->assertStatus(200);
        $dashboardResponse->assertSee('Radar Rantai Pasok Kontinental');
        $dashboardResponse->assertSee('SEMUA JALUR');
    }
}
