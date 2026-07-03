<?php

namespace App\Listeners;

use App\Enums\ReservationStatus;
use App\Events\PaymentCompleted;
use App\Jobs\GeneratePaymentDocumentsJob;
use App\Models\Deposit;
use App\Models\Payment;
use App\Models\Reservation;
use App\Notifications\PaymentNotification;
use App\Services\ActivityLogService;
use App\Services\ContractService;
use App\Services\HistoryService;
use Illuminate\Support\Facades\Log;

class HandlePaymentCompleted
{
    public function __construct(
        private ActivityLogService $logService,
        private ContractService $contractService,
        private HistoryService $historyService
    ) {}

    public function handle(PaymentCompleted $event): void
    {
        $payment = $event->payment->load(['user', 'reservation']);

        try {
            $payment->user->notify(new PaymentNotification($payment));
        } catch (\Throwable $exception) {
            Log::warning('Notification paiement échouée.', ['error' => $exception->getMessage()]);
        }

        GeneratePaymentDocumentsJob::dispatch($payment->id);

        if ($payment->type === 'deposit' && $payment->reservation) {
            $reservation = $payment->reservation;

            $reservation->update(['status' => ReservationStatus::DepositPaid]);

            Deposit::firstOrCreate(
                ['reservation_id' => $reservation->id],
                ['payment_id' => $payment->id, 'amount' => $payment->amount, 'status' => 'held']
            );

            $this->contractService->generate($reservation);
        }

        $this->logService->log(
            'payment_completed',
            "Paiement {$payment->reference} complété",
            $payment->user,
            'info',
            Payment::class,
            $payment->id
        );

        $this->historyService->record(
            $payment->user,
            'payment_completed',
            "Paiement {$payment->reference} complété",
            Payment::class,
            $payment->id
        );
    }
}
