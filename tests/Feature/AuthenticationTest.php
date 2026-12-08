<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_login_screen(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('ALTRACE CARGO');
    }

    public function test_user_can_authenticate_with_valid_credentials(): void
    {
        $user = User::create([
            'name' => 'Demo User',
            'email' => 'testuser@cargotrace.com',
            'password' => bcrypt('secret123'),
            'role' => 'CUSTOMER',
        ]);

        $response = $this->post('/login', [
            'email' => 'testuser@cargotrace.com',
            'password' => 'secret123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_cannot_authenticate_with_invalid_credentials(): void
    {
        $user = User::create([
            'name' => 'Demo User',
            'email' => 'testuser@cargotrace.com',
            'password' => bcrypt('secret123'),
            'role' => 'CUSTOMER',
        ]);

        $response = $this->post('/login', [
            'email' => 'testuser@cargotrace.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_unauthenticated_user_is_redirected_to_login(): void
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');
    }

    public function test_user_can_logout(): void
    {
        $user = User::create([
            'name' => 'Demo User',
            'email' => 'testuser@cargotrace.com',
            'password' => bcrypt('secret123'),
            'role' => 'ADMIN',
        ]);

        $response = $this->actingAs($user)->post('/logout');
        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_quick_switch_bypass_is_disabled_and_switch_account_requires_relogin(): void
    {
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@cargotrace.com',
            'password' => bcrypt('secret123'),
            'role' => 'ADMIN',
        ]);

        $customer = User::create([
            'name' => 'Customer User',
            'email' => 'customer@cargotrace.com',
            'password' => bcrypt('secret123'),
            'role' => 'CUSTOMER',
        ]);

        $this->get('/quick-switch/' . $admin->id)->assertStatus(404);

        $dashboard = $this->actingAs($customer)->get('/dashboard');
        $dashboard->assertStatus(200);
        $dashboard->assertDontSee('quick-switch');
        $dashboard->assertSee(route('auth.switch-account'), false);

        // Switching to ADMIN must log the user out and redirect to /login without authenticating as ADMIN
        $switchResponse = $this->actingAs($customer)->post('/switch-account', [
            'role' => 'ADMIN',
        ]);
        $switchResponse->assertRedirect(route('login', ['email' => 'admin@cargotrace.com']));
        $this->assertGuest();
    }
}
