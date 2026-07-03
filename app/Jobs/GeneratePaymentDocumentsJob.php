<?php

namespace App\Jobs;

use App\Mail\PaymentConfirmedMail;
use App\Models\Payment;
use App\Services\PdfService;
use App\Services\SafeMailService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class GeneratePaymentDocumentsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $paymentId) {}

    public function handle(PdfService $pdfService, SafeMailService $mailService): void
    {
        $payment = Payment::with(['user', 'reservation.vehicle'])->find($this->paymentId);

        if (! $payment) {
            Log::warning('GeneratePaymentDocumentsJob : paiement introuvable.', ['id' => $this->paymentId]);

            return;
        }

        if ($payment->receipt_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($payment->receipt_path)) {
            Log::info('Documents paiement déjà générés, envoi ignoré.', ['payment_reference' => $payment->reference]);

            return;
        }

        $receiptPath = $pdfService->generateReceipt($payment);

        if ($payment->reservation) {
            $pdfService->generateInvoice($payment->reservation);
        }

        $payment->refresh();

        $mailable = new PaymentConfirmedMail($payment);
        if ($payment->receipt_path) {
            $mailable->attachFromStorageDisk('public', $payment->receipt_path, 'recu-'.$payment->reference.'.pdf');
        }

        $mailService->dispatch($mailable, $payment->user->email);

        Log::info('Documents paiement générés et email dispatché.', [
            'payment_reference' => $payment->reference,
            'receipt_path' => $receiptPath,
        ]);
    }
}
