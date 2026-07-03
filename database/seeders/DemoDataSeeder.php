<?php

namespace Database\Seeders;

use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Models\Contract;
use App\Models\Deposit;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\ContractService;
use App\Models\History;
use App\Services\PdfService;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::where('email', 'client@exemple.com')->first();
        $renter = User::where('email', 'gestionnaire@exemple.com')->first();
        $vehicle = Vehicle::where('plate_number', 'KIN-DEMO-001')->first();

        if (! $owner || ! $renter || ! $vehicle) {
            return;
        }

        $reservation = Reservation::updateOrCreate(
            ['reference' => 'RES-DEMO-001'],
            [
                'vehicle_id' => $vehicle->id,
                'client_id' => $renter->id,
                'owner_id' => $owner->id,
                'start_date' => now()->addDays(3)->toDateString(),
                'end_date' => now()->addDays(6)->toDateString(),
                'days' => 4,
                'daily_rate' => $vehicle->price_per_day,
                'total_amount' => $vehicle->price_per_day * 4,
                'deposit_amount' => $vehicle->deposit_amount,
                'status' => ReservationStatus::DepositPaid,
                'notes' => 'Réservation de démonstration pour la soutenance.',
            ]
        );

        $payment = Payment::updateOrCreate(
            ['reference' => 'LP-DEMO-001'],
            [
                'reservation_id' => $reservation->id,
                'user_id' => $renter->id,
                'amount' => $vehicle->deposit_amount,
                'type' => 'deposit',
                'status' => PaymentStatus::Completed,
                'payment_method' => 'labpay',
                'labpay_reference' => 'LABPAY-DEMO-001',
                'paid_at' => now(),
            ]
        );

        Deposit::updateOrCreate(
            ['reservation_id' => $reservation->id],
            ['payment_id' => $payment->id, 'amount' => $payment->amount, 'status' => 'held']
        );

        if (! $reservation->contract) {
            app(ContractService::class)->generate($reservation);
        }

        app(PdfService::class)->generateReceipt($payment);
        app(PdfService::class)->generateInvoice($reservation);

        Review::updateOrCreate(
            ['reservation_id' => $reservation->id, 'reviewer_id' => $renter->id],
            [
                'reviewed_id' => $owner->id,
                'vehicle_id' => $vehicle->id,
                'rating' => 5,
                'comment' => 'Excellent véhicule, propriétaire très réactif. Je recommande !',
            ]
        );

        $reservation->refresh();

        History::firstOrCreate(
            ['user_id' => $renter->id, 'action' => 'reservation_created', 'entity_id' => $reservation->id],
            ['entity_type' => Reservation::class, 'description' => "Réservation {$reservation->reference} créée"]
        );
        History::firstOrCreate(
            ['user_id' => $renter->id, 'action' => 'payment_completed', 'entity_id' => $payment->id],
            ['entity_type' => Payment::class, 'description' => "Paiement caution {$payment->reference}"]
        );
        if ($reservation->contract) {
            History::firstOrCreate(
                ['user_id' => $owner->id, 'action' => 'contract_generated', 'entity_id' => $reservation->contract->id],
                ['entity_type' => Contract::class, 'description' => "Contrat généré pour {$reservation->reference}"]
            );
        }
    }
}
