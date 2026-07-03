<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(UserSeeder::class);
    }

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_admin_can_login_and_is_redirected_to_admin_dashboard(): void
    {
        $response = $this->post('/login', [
            'email' => 'admin@exemple.com',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('admin.dashboard', absolute: false));
    }

    public function test_manager_can_login_and_is_redirected_to_manager_dashboard(): void
    {
        $response = $this->post('/login', [
            'email' => 'gestionnaire@exemple.com',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('manager.dashboard', absolute: false));
    }

    public function test_client_can_login_and_is_redirected_to_client_dashboard(): void
    {
        $response = $this->post('/login', [
            'email' => 'client@exemple.com',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('client.dashboard', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $this->post('/login', [
            'email' => 'admin@exemple.com',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $this->get('/login')
            ->assertSee('Email ou mot de passe incorrect', false);
    }

    public function test_users_can_not_authenticate_with_unknown_email(): void
    {
        $this->post('/login', [
            'email' => 'inconnu@exemple.com',
            'password' => 'password',
        ]);

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::where('email', 'client@exemple.com')->update(['is_active' => false]);

        $this->post('/login', [
            'email' => 'client@exemple.com',
            'password' => 'password',
        ]);

        $this->assertGuest();
        $this->get('/login')
            ->assertSee('Votre compte est désactivé', false);
    }

    public function test_unverified_user_is_redirected_to_verification_notice(): void
    {
        User::where('email', 'client@exemple.com')->update(['email_verified_at' => null]);

        $response = $this->post('/login', [
            'email' => 'client@exemple.com',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('verification.notice', absolute: false));
    }

    public function test_session_persists_after_login(): void
    {
        $this->post('/login', [
            'email' => 'admin@exemple.com',
            'password' => 'password',
        ]);

        $this->get(route('admin.dashboard'))
            ->assertOk();
    }

    public function test_users_can_logout(): void
    {
        $user = User::where('email', 'admin@exemple.com')->first();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_email_is_normalized_to_lowercase(): void
    {
        $response = $this->post('/login', [
            'email' => 'ADMIN@EXEMPLE.COM',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('admin.dashboard', absolute: false));
    }
}
