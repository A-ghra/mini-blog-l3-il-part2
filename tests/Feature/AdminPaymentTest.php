<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\LabPayService;
use App\Support\LabPayOperator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.labpay.api_key' => 'test-api-key',
            'services.labpay.api_url' => 'https://api.labyrinthe-rdc.com',
            'app.url' => 'https://example.com',
        ]);
    }

    public function test_duplicate_payment_initiation_is_prevented(): void
    {
        Http::fake([
            'api.labyrinthe-rdc.com/*' => Http::response([
                'success' => true,
                'reference' => 'lab-ref-dup',
                'orderNumber' => 'order-dup',
            ], 200),
        ]);

        [$client, $reservation] = $this->createPendingReservation();
        $service = app(LabPayService::class);

        $first = $service->initiatePayment($reservation, $client, 100, LabPayOperator::REFERENCE_MPESA_PHONE_LOCAL, 'deposit', 'mpesa');
        $second = $service->initiatePayment($reservation, $client, 100, LabPayOperator::REFERENCE_MPESA_PHONE_LOCAL, 'deposit', 'mpesa');

        $this->assertEquals($first->id, $second->id);
        $this->assertEquals(1, Payment::where('reservation_id', $reservation->id)->count());
    }

    public function test_admin_can_update_payment_status(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $payment = Payment::factory()->create(['status' => PaymentStatus::Pending]);

        $response = $this->actingAs($admin)->patch(route('admin.payments.status', $payment), [
            'status' => PaymentStatus::Completed->value,
        ]);

        $response->assertRedirect();
        $this->assertEquals(PaymentStatus::Completed, $payment->fresh()->status);
    }

    public function test_admin_can_view_payments_index(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        Payment::factory()->count(3)->create();

        $response = $this->actingAs($admin)->get(route('admin.payments.index'));

        $response->assertOk();
        $response->assertSee('Paiements');
    }

    private function createPendingReservation(): array
    {
        $owner = User::factory()->create(['role' => UserRole::Client]);
        $client = User::factory()->create(['role' => UserRole::Client]);
        $vehicle = Vehicle::factory()->create(['user_id' => $owner->id, 'deposit_amount' => 100]);

        $reservation = Reservation::factory()->create([
            'vehicle_id' => $vehicle->id,
            'client_id' => $client->id,
            'owner_id' => $owner->id,
            'deposit_amount' => 100,
        ]);

        return [$client, $reservation];
    }
}
