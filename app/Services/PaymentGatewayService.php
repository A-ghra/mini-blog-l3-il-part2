<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Transaction;
use App\Models\User;

/**
 * Passerelle paiement — LabPay (Labyrinthe RDC) uniquement.
 */
class PaymentGatewayService
{
    public function __construct(
        private LabPayService $labPayService,
    ) {}

    public function driver(): string
    {
        return 'labpay';
    }

    public function initiatePayment(
        Reservation $reservation,
        User $user,
        float $amount,
        string $phone,
        string $type = 'deposit',
        ?string $provider = null,
    ): Payment {
        return $this->labPayService->initiatePayment($reservation, $user, $amount, $phone, $type, $provider);
    }

    public function syncTransactionStatus(Transaction $transaction): Transaction
    {
        return $this->labPayService->syncTransactionStatus($transaction);
    }
}
