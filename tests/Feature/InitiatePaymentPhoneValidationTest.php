<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\LabPayPhoneService;
use App\Support\LabPayOperator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InitiatePaymentPhoneValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.labpay.api_key' => 'real-labpay-token',
            'services.labpay.api_url' => 'https://api.labyrinthe-rdc.com',
            'services.labpay.mock' => false,
            'app.url' => 'https://tunnel.example.com',
        ]);
    }

    public function test_accepts_valid_rdc_phone_formats(): void
    {
        foreach (['0814680761', '+243814680761', '243814680761'] as $phone) {
            Http::fake([
                'api.labyrinthe-rdc.com/*' => Http::response([
                    'success' => true,
                    'reference' => 'lab-ref-fmt',
                    'orderNumber' => 'order-fmt',
                ], 200),
            ]);

            [$client, $reservation] = $this->createPendingReservation();

            $response = $this->actingAs($client)->post(route('client.checkout.pay', $reservation), [
                'phone' => $phone,
                'provider' => 'mpesa',
                'amount' => 100,
            ]);

            $response->assertSessionDoesntHaveErrors('phone');
            $response->assertRedirect(route('client.payment', $reservation));

            $transaction = $reservation->fresh()->payments()->first()?->transactions()->first();
            $this->assertSame(LabPayOperator::REFERENCE_MPESA_PHONE_INTERNATIONAL, $transaction?->phone);
        }
    }

    public function test_auto_corrects_provider_on_checkout(): void
    {
        Http::fake([
            'api.labyrinthe-rdc.com/*' => Http::response([
                'success' => true,
                'reference' => 'lab-ref-ac',
                'orderNumber' => 'order-ac',
            ], 200),
        ]);

        [$client, $reservation] = $this->createPendingReservation();

        $this->actingAs($client)->post(route('client.checkout.pay', $reservation), [
            'phone' => '0841234567',
            'provider' => 'mpesa',
            'amount' => 100,
        ])->assertSessionDoesntHaveErrors('phone')
            ->assertRedirect(route('client.payment', $reservation));

        $transaction = $reservation->fresh()->payments()->first()?->transactions()->first();
        $this->assertSame('+243841234567', $transaction?->phone);
    }

    public function test_rejects_invalid_phone_formats(): void
    {
        $cases = [
            ['0711234567', 'mpesa'],
            ['123456', 'mpesa'],
            ['+254700123456', 'mpesa'],
            ['abcdefghij', 'mpesa'],
        ];

        foreach ($cases as [$phone, $provider]) {
            Http::fake();

            [$client, $reservation] = $this->createPendingReservation();

            $response = $this->actingAs($client)->post(route('client.checkout.pay', $reservation), [
                'phone' => $phone,
                'provider' => $provider,
                'amount' => 100,
            ]);

            $response->assertSessionHasErrors('phone');
            $errors = session('errors')->get('phone');
            $this->assertNotContains('The phone field must not be greater than 10 characters.', $errors);
            Http::assertNothingSent();
        }
    }

    public function test_orange_format_accepted(): void
    {
        Http::fake([
            'api.labyrinthe-rdc.com/*' => Http::response([
                'success' => true,
                'reference' => 'lab-ref-or',
                'orderNumber' => 'order-or',
            ], 200),
        ]);

        [$client, $reservation] = $this->createPendingReservation();

        $this->actingAs($client)->post(route('client.checkout.pay', $reservation), [
            'phone' => '0841234567',
            'provider' => 'orange_money',
            'amount' => 100,
        ])->assertSessionDoesntHaveErrors('phone');
    }

    public function test_airtel_format_accepted(): void
    {
        Http::fake([
            'api.labyrinthe-rdc.com/*' => Http::response([
                'success' => true,
                'reference' => 'lab-ref-at',
                'orderNumber' => 'order-at',
            ], 200),
        ]);

        [$client, $reservation] = $this->createPendingReservation();

        $this->actingAs($client)->post(route('client.checkout.pay', $reservation), [
            'phone' => '0991234567',
            'provider' => 'airtel_money',
            'amount' => 100,
        ])->assertSessionDoesntHaveErrors('phone');
    }

    public function test_custom_message_on_invalid_phone(): void
    {
        Http::fake();

        [$client, $reservation] = $this->createPendingReservation();

        $response = $this->actingAs($client)->post(route('client.checkout.pay', $reservation), [
            'phone' => '+254700123456',
            'provider' => 'mpesa',
            'amount' => 100,
        ]);

        $response->assertSessionHasErrors([
            'phone' => LabPayPhoneService::INVALID_MESSAGE,
        ]);
    }

    public function test_screenshot_scenario_0814680761_never_max_10_error(): void
    {
        Http::fake([
            'api.labyrinthe-rdc.com/*' => Http::response([
                'success' => true,
                'reference' => 'lab-ref-screenshot',
                'orderNumber' => 'order-screenshot',
            ], 200),
        ]);

        [$client, $reservation] = $this->createPendingReservation();

        $response = $this->actingAs($client)->post(route('client.checkout.pay', $reservation), [
            'phone' => '0814680761',
            'provider' => 'mpesa',
            'amount' => 12,
        ]);

        $response->assertSessionDoesntHaveErrors('phone');
        $response->assertRedirect(route('client.payment', $reservation));

        $errors = session('errors')?->get('phone') ?? [];
        $this->assertNotContains('The phone field must not be greater than 10 characters.', $errors);
    }

    private function createPendingReservation(): array
    {
        $owner = User::factory()->create(['role' => UserRole::Client]);
        $client = User::factory()->create([
            'role' => UserRole::Client,
            'phone' => LabPayOperator::REFERENCE_MPESA_PHONE_INTERNATIONAL,
        ]);
        $vehicle = Vehicle::factory()->create(['user_id' => $owner->id, 'deposit_amount' => 100]);

        $reservation = Reservation::factory()->create([
            'vehicle_id' => $vehicle->id,
            'client_id' => $client->id,
            'owner_id' => $owner->id,
            'deposit_amount' => 100,
            'status' => ReservationStatus::Pending,
        ]);

        return [$client, $reservation];
    }
}
