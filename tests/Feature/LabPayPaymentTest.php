<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Jobs\ProcessLabPayCallbackJob;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\LabPayService;
use App\Support\LabPayOperator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class LabPayPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.labpay.api_key' => 'real-labpay-token',
            'services.labpay.api_url' => 'https://api.labyrinthe-rdc.com',
            'services.labpay.currency' => 'CDF',
            'services.labpay.mock' => false,
            'services.payment.driver' => 'labpay',
            'app.url' => 'https://tunnel.example.com',
            'services.labpay.callback_url' => 'https://tunnel.example.com/api/labpay/webhook',
        ]);
    }

    public function test_labpay_api_called_with_real_payload(): void
    {
        Http::fake([
            'api.labyrinthe-rdc.com/*' => function ($request) {
                $body = $request->data();
                $this->assertSame(LabPayOperator::REFERENCE_MPESA_PHONE_LOCAL, $body['phone']);
                $this->assertSame('mpesa', $body['operator']);
                $this->assertSame('CDF', $body['currency']);
                $this->assertEquals(100, $body['amount']);

                return Http::response([
                    'success' => true,
                    'reference' => 'lab-ref-123',
                    'orderNumber' => 'order-456',
                    'message' => 'Transaction initiée',
                ], 200);
            },
        ]);

        [$client, $reservation] = $this->createPendingReservation();

        $response = $this->actingAs($client)->post(route('client.reservations.pay', $reservation), [
            'phone' => LabPayOperator::REFERENCE_MPESA_PHONE_LOCAL,
            'provider' => 'mpesa',
            'amount' => 100,
        ]);

        $response->assertStatus(302);
        $response->assertRedirect(route('client.payment', $reservation));

        $payment = $reservation->fresh()->payments()->first();
        $this->assertEquals(PaymentStatus::Processing, $payment->status);
        $this->assertEquals('labpay', $payment->payment_method);
        $this->assertEquals('lab-ref-123', $payment->labpay_reference);

        $transaction = $payment->transactions()->first();
        $this->assertEquals('mpesa', $transaction->provider);
        $this->assertEquals(LabPayOperator::REFERENCE_MPESA_PHONE_INTERNATIONAL, $transaction->phone);
        $this->assertEquals('order-456', $transaction->transaction_labpay_id);
    }

    public function test_invalid_phone_rejected_before_api(): void
    {
        Http::fake();

        [$client, $reservation] = $this->createPendingReservation();

        $response = $this->actingAs($client)->post(route('client.reservations.pay', $reservation), [
            'phone' => '+254700123456',
            'provider' => 'mpesa',
            'amount' => 100,
        ]);

        $response->assertSessionHasErrors('phone');
        Http::assertNothingSent();
    }

    public function test_callback_confirms_payment_and_reservation(): void
    {
        Queue::fake();

        Http::fake([
            'api.labyrinthe-rdc.com/*' => Http::response([
                'success' => true,
                'reference' => 'lab-ref-cb',
                'orderNumber' => 'order-cb',
            ], 200),
        ]);

        [$client, $reservation] = $this->createPendingReservation();
        $payment = app(LabPayService::class)->initiatePayment(
            $reservation,
            $client,
            100.0,
            LabPayOperator::REFERENCE_MPESA_PHONE_LOCAL,
            'deposit',
            'mpesa'
        );

        $this->postJson(route('labpay.webhook'), [
            'reference' => $payment->labpay_reference,
            'results' => ['status' => ['code' => 2]],
        ])->assertOk();

        Queue::assertPushed(ProcessLabPayCallbackJob::class);

        (new ProcessLabPayCallbackJob([
            'reference' => $payment->labpay_reference,
            'results' => ['status' => ['code' => 2]],
        ]))->handle(app(LabPayService::class));

        $payment->refresh();
        $reservation->refresh();

        $this->assertEquals(PaymentStatus::Completed, $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertEquals(TransactionStatus::Success, $payment->transactions()->first()->status);
        $this->assertEquals(ReservationStatus::DepositPaid, $reservation->status);
    }

    public function test_api_rejection_marks_payment_failed(): void
    {
        Http::fake([
            'api.labyrinthe-rdc.com/*' => Http::response([
                'success' => false,
                'message' => 'Token invalide',
            ], 403),
        ]);

        [$client, $reservation] = $this->createPendingReservation();

        $this->expectException(\App\Exceptions\LabPayException::class);

        app(LabPayService::class)->initiatePayment(
            $reservation,
            $client,
            100.0,
            LabPayOperator::REFERENCE_MPESA_PHONE_LOCAL,
            'deposit',
            'mpesa'
        );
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
