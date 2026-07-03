<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\LabPayPhoneService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ValidatePaymentPhoneApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_validates_mpesa_local_format(): void
    {
        $user = User::factory()->create(['role' => UserRole::Client]);

        $response = $this->actingAs($user)->postJson(route('payment.validate-phone'), [
            'phone' => '0811234567',
            'provider' => 'mpesa',
        ]);

        $response->assertOk()
            ->assertJson([
                'valid' => true,
                'normalized' => '+243811234567',
                'operator' => 'mpesa',
            ]);
    }

    public function test_validates_mpesa_international_format(): void
    {
        $user = User::factory()->create(['role' => UserRole::Client]);

        $response = $this->actingAs($user)->postJson(route('payment.validate-phone'), [
            'phone' => '+243811234567',
            'provider' => 'mpesa',
        ]);

        $response->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('operator', 'mpesa');
    }

    public function test_validates_orange_money(): void
    {
        $user = User::factory()->create(['role' => UserRole::Client]);

        $response = $this->actingAs($user)->postJson(route('payment.validate-phone'), [
            'phone' => '0841234567',
            'provider' => 'orange_money',
        ]);

        $response->assertOk()
            ->assertJson([
                'valid' => true,
                'operator' => 'orange_money',
                'normalized' => '+243841234567',
            ]);
    }

    public function test_validates_airtel_money(): void
    {
        $user = User::factory()->create(['role' => UserRole::Client]);

        $response = $this->actingAs($user)->postJson(route('payment.validate-phone'), [
            'phone' => '0971234567',
            'provider' => 'airtel_money',
        ]);

        $response->assertOk()
            ->assertJson([
                'valid' => true,
                'operator' => 'airtel_money',
            ]);
    }

    public function test_auto_corrects_operator_when_mismatch(): void
    {
        $user = User::factory()->create(['role' => UserRole::Client]);

        $response = $this->actingAs($user)->postJson(route('payment.validate-phone'), [
            'phone' => '0841234567',
            'provider' => 'mpesa',
        ]);

        $response->assertOk()
            ->assertJson([
                'valid' => true,
                'operator' => 'orange_money',
                'auto_corrected' => true,
            ]);
    }

    public function test_rejects_non_rdc_number(): void
    {
        $user = User::factory()->create(['role' => UserRole::Client]);

        $response = $this->actingAs($user)->postJson(route('payment.validate-phone'), [
            'phone' => '+254700123456',
            'provider' => 'mpesa',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'valid' => false,
                'message' => LabPayPhoneService::INVALID_MESSAGE,
            ]);
    }

    public function test_rejects_too_long_number(): void
    {
        $user = User::factory()->create(['role' => UserRole::Client]);

        $this->actingAs($user)->postJson(route('payment.validate-phone'), [
            'phone' => '089123456789',
            'provider' => 'mpesa',
        ])->assertStatus(422)
            ->assertJson([
                'valid' => false,
                'message' => LabPayPhoneService::INVALID_MESSAGE,
            ]);
    }

    public function test_requires_authentication(): void
    {
        $this->postJson(route('payment.validate-phone'), [
            'phone' => '0811234567',
        ])->assertUnauthorized();
    }
}
