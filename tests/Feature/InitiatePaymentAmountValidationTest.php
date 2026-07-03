<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\LabPayOperator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InitiatePaymentAmountValidationTest extends TestCase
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

    public function test_accepts_amount_equal_to_deposit(): void
    {
        Http::fake([
            'api.labyrinthe-rdc.com/*' => Http::response([
                'success' => true,
                'reference' => 'lab-ref-amt',
                'orderNumber' => 'order-amt',
            ], 200),
        ]);

        [$client, $reservation] = $this->createReservationWithDeposit(12);

        $this->actingAs($client)->post(route('client.checkout.pay', $reservation), $this->payload(12))
            ->assertSessionDoesntHaveErrors('amount');
    }

    public function test_accepts_amount_below_deposit(): void
    {
        Http::fake([
            'api.labyrinthe-rdc.com/*' => Http::response([
                'success' => true,
                'reference' => 'lab-ref-amt2',
                'orderNumber' => 'order-amt2',
            ], 200),
        ]);

        [$client, $reservation] = $this->createReservationWithDeposit(12);

        $this->actingAs($client)->post(route('client.checkout.pay', $reservation), $this->payload(10))
            ->assertSessionDoesntHaveErrors('amount');
    }

    public function test_rejects_amount_above_deposit(): void
    {
        Http::fake();

        [$client, $reservation] = $this->createReservationWithDeposit(12);

        $response = $this->actingAs($client)->post(route('client.checkout.pay', $reservation), $this->payload(13));

        $response->assertSessionHasErrors('amount');
        $this->assertStringContainsString('12 CDF', session('errors')->first('amount'));
        Http::assertNothingSent();
    }

    public function test_rejects_large_amount(): void
    {
        Http::fake();

        [$client, $reservation] = $this->createReservationWithDeposit(12);

        $this->actingAs($client)->post(route('client.checkout.pay', $reservation), $this->payload(100))
            ->assertSessionHasErrors('amount');

        Http::assertNothingSent();
    }

    public function test_rejects_negative_amount(): void
    {
        Http::fake();

        [$client, $reservation] = $this->createReservationWithDeposit(12);

        $this->actingAs($client)->post(route('client.checkout.pay', $reservation), $this->payload(-5))
            ->assertSessionHasErrors('amount');

        Http::assertNothingSent();
    }

    public function test_deposit_amount_cdf_falls_back_to_vehicle(): void
    {
        $owner = User::factory()->create(['role' => UserRole::Client]);
        $client = User::factory()->create(['role' => UserRole::Client]);
        $vehicle = Vehicle::factory()->create(['user_id' => $owner->id, 'deposit_amount' => 12]);

        $reservation = Reservation::factory()->create([
            'vehicle_id' => $vehicle->id,
            'client_id' => $client->id,
            'owner_id' => $owner->id,
            'deposit_amount' => 0,
            'status' => ReservationStatus::Pending,
        ]);

        $this->assertSame(12.0, $reservation->fresh(['vehicle'])->depositAmountCdf());
        $this->assertTrue($reservation->canPayAmount(12));
    }

    private function createReservationWithDeposit(float $deposit): array
    {
        $owner = User::factory()->create(['role' => UserRole::Client]);
        $client = User::factory()->create([
            'role' => UserRole::Client,
            'phone' => LabPayOperator::REFERENCE_MPESA_PHONE_INTERNATIONAL,
        ]);
        $vehicle = Vehicle::factory()->create(['user_id' => $owner->id, 'deposit_amount' => $deposit]);

        $reservation = Reservation::factory()->create([
            'vehicle_id' => $vehicle->id,
            'client_id' => $client->id,
            'owner_id' => $owner->id,
            'deposit_amount' => $deposit,
            'status' => ReservationStatus::Pending,
        ]);

        return [$client, $reservation];
    }

    private function payload(float $amount): array
    {
        return [
            'phone' => LabPayOperator::REFERENCE_MPESA_PHONE_LOCAL,
            'provider' => 'mpesa',
            'amount' => $amount,
        ];
    }
}
