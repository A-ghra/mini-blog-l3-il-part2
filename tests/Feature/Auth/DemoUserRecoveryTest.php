<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\DemoUserService;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoUserRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_user_service_restores_missing_accounts(): void
    {
        $this->assertSame(0, User::count());

        app(DemoUserService::class)->ensureDemoUsersExist();

        $this->assertTrue(User::where('email', 'admin@exemple.com')->exists());
        $this->assertTrue(User::where('email', 'gestionnaire@exemple.com')->exists());
        $this->assertTrue(User::where('email', 'client@exemple.com')->exists());
    }

    public function test_user_seeder_creates_valid_passwords(): void
    {
        $this->seed(UserSeeder::class);

        $admin = User::where('email', 'admin@exemple.com')->first();

        $this->assertNotNull($admin);
        $this->assertTrue(password_verify('password', $admin->getAuthPassword()));
    }
}
