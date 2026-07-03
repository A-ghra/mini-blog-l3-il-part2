<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Contract;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminContractPaymentCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_payment(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $client = User::factory()->create(['role' => UserRole::Client]);

        $response = $this->actingAs($admin)->post(route('admin.payments.store'), [
            'user_id' => $client->id,
            'amount' => 150.00,
            'type' => 'deposit',
            'status' => PaymentStatus::Completed->value,
            'payment_method' => 'cash',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('payments', [
            'user_id' => $client->id,
            'amount' => 150.00,
            'status' => 'completed',
        ]);
    }

    public function test_admin_can_delete_payment(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $payment = Payment::factory()->create();

        $response = $this->actingAs($admin)->delete(route('admin.payments.destroy', $payment));

        $response->assertRedirect(route('admin.payments.index'));
        $this->assertDatabaseMissing('payments', ['id' => $payment->id]);
    }

    public function test_admin_can_create_contract_from_reservation(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $owner = User::factory()->create(['role' => UserRole::Client]);
        $client = User::factory()->create(['role' => UserRole::Client]);
        $vehicle = Vehicle::factory()->create(['user_id' => $owner->id]);
        $reservation = Reservation::factory()->create([
            'vehicle_id' => $vehicle->id,
            'client_id' => $client->id,
            'owner_id' => $owner->id,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.contracts.store'), [
            'reservation_id' => $reservation->id,
            'status' => 'pending_signatures',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('contracts', ['reservation_id' => $reservation->id]);
    }

    public function test_admin_can_delete_contract(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $owner = User::factory()->create(['role' => UserRole::Client]);
        $client = User::factory()->create(['role' => UserRole::Client]);
        $vehicle = Vehicle::factory()->create(['user_id' => $owner->id]);
        $reservation = Reservation::factory()->create([
            'vehicle_id' => $vehicle->id,
            'client_id' => $client->id,
            'owner_id' => $owner->id,
        ]);
        $contract = Contract::create([
            'contract_number' => 'CTR-TEST-001',
            'reservation_id' => $reservation->id,
            'content' => 'Test content',
            'status' => 'draft',
        ]);

        $response = $this->actingAs($admin)->delete(route('admin.contracts.destroy', $contract));

        $response->assertRedirect(route('admin.contracts.index'));
        $this->assertDatabaseMissing('contracts', ['id' => $contract->id]);
    }

    public function test_client_cannot_create_payment(): void
    {
        $client = User::factory()->create(['role' => UserRole::Client]);

        $response = $this->actingAs($client)->get(route('admin.payments.create'));

        $response->assertForbidden();
    }
}
