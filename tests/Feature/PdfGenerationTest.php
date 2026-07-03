<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\PdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PdfGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_receipt_pdf_is_generated_with_unique_filename(): void
    {
        Storage::fake('public');

        $payment = $this->createCompletedPayment();
        $path = app(PdfService::class)->generateReceipt($payment);

        $this->assertTrue(Storage::disk('public')->exists($path));
        $this->assertStringStartsWith('receipts/', $path);
        $this->assertStringEndsWith('.pdf', $path);
        $this->assertEquals($path, $payment->fresh()->receipt_path);
    }

    public function test_authenticated_user_can_download_receipt(): void
    {
        Storage::fake('public');

        $payment = $this->createCompletedPayment();
        $path = app(PdfService::class)->generateReceipt($payment);

        $response = $this->actingAs($payment->user)->get(route('pdf.receipt', $payment));

        $response->assertOk();
        $response->assertHeader('content-disposition');
    }

    private function createCompletedPayment(): Payment
    {
        $owner = User::factory()->create(['role' => UserRole::Client]);
        $client = User::factory()->create(['role' => UserRole::Client]);
        $vehicle = Vehicle::factory()->create(['user_id' => $owner->id]);

        $reservation = Reservation::factory()->create([
            'vehicle_id' => $vehicle->id,
            'client_id' => $client->id,
            'owner_id' => $owner->id,
        ]);

        return Payment::factory()->create([
            'reservation_id' => $reservation->id,
            'user_id' => $client->id,
            'status' => 'completed',
            'paid_at' => now(),
        ]);
    }
}
