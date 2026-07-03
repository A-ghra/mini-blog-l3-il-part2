<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentAdminService
{
    public function __construct(private ActivityLogService $activityLogService) {}

    public function create(array $data, User $admin): Payment
    {
        $reference = 'LP-'.strtoupper(Str::random(12));
        $status = PaymentStatus::from($data['status']);

        $payment = Payment::create([
            'reference' => $reference,
            'reservation_id' => $data['reservation_id'] ?? null,
            'user_id' => $data['user_id'],
            'amount' => $data['amount'],
            'type' => $data['type'],
            'status' => $status,
            'payment_method' => $data['payment_method'],
            'labpay_reference' => $data['labpay_reference'] ?? null,
            'paid_at' => $status === PaymentStatus::Completed ? now() : null,
            'metadata' => ['created_by_admin' => $admin->id],
        ]);

        $txnStatus = match ($status) {
            PaymentStatus::Completed => TransactionStatus::Success,
            PaymentStatus::Failed, PaymentStatus::Refunded => TransactionStatus::Failed,
            default => TransactionStatus::Pending,
        };

        Transaction::create([
            'payment_id' => $payment->id,
            'user_id' => $payment->user_id,
            'reservation_id' => $payment->reservation_id,
            'type' => 'debit',
            'amount' => $payment->amount,
            'reference' => 'TXN-'.strtoupper(Str::random(12)),
            'status' => $txnStatus,
            'metadata' => ['payment_reference' => $reference],
        ]);

        $this->logAction('payment_created', "Paiement {$reference} créé par l'admin", $admin, $payment);

        return $payment->fresh(['user', 'reservation']);
    }

    public function update(Payment $payment, array $data, User $admin): Payment
    {
        $previous = $payment->only(['amount', 'status', 'type', 'payment_method']);

        if (isset($data['status'])) {
            $status = PaymentStatus::from($data['status']);
            $data['paid_at'] = $status === PaymentStatus::Completed ? ($payment->paid_at ?? now()) : null;

            $txnStatus = match ($status) {
                PaymentStatus::Completed => TransactionStatus::Success,
                PaymentStatus::Failed, PaymentStatus::Refunded => TransactionStatus::Failed,
                default => TransactionStatus::Pending,
            };
            $payment->transactions()->update(['status' => $txnStatus]);
        }

        $payment->update($data);

        $this->logAction(
            'payment_updated',
            "Paiement {$payment->reference} modifié par l'admin",
            $admin,
            $payment,
            'info',
            ['previous' => $previous, 'new' => $payment->fresh()->only(['amount', 'status', 'type', 'payment_method'])]
        );

        return $payment->fresh(['user', 'reservation', 'transactions']);
    }

    public function delete(Payment $payment, User $admin): void
    {
        $reference = $payment->reference;

        $this->logAction('payment_deleted', "Paiement {$reference} supprimé par l'admin", $admin, $payment, 'warning');

        $payment->transactions()->delete();
        $payment->delete();

        Log::warning('Paiement supprimé par admin.', ['reference' => $reference, 'admin_id' => $admin->id]);
    }

    public function updateStatus(Payment $payment, PaymentStatus $status, User $admin): Payment
    {
        $previous = $payment->status;

        $updates = ['status' => $status];

        if ($status === PaymentStatus::Completed && ! $payment->paid_at) {
            $updates['paid_at'] = now();
        }

        if (in_array($status, [PaymentStatus::Failed, PaymentStatus::Refunded], true)) {
            $updates['paid_at'] = null;
        }

        $payment->update($updates);

        $transactionStatus = match ($status) {
            PaymentStatus::Completed => TransactionStatus::Success,
            PaymentStatus::Failed, PaymentStatus::Refunded => TransactionStatus::Failed,
            default => TransactionStatus::Pending,
        };

        $payment->transactions()->update(['status' => $transactionStatus]);

        $this->activityLogService->log(
            'payment_status_updated',
            "Paiement {$payment->reference} : {$previous->value} → {$status->value}",
            $admin,
            'info',
            Payment::class,
            $payment->id,
            context: ['previous' => $previous->value, 'new' => $status->value]
        );

        return $payment->fresh(['user', 'reservation', 'transactions']);
    }

    public function cancel(Payment $payment, User $admin, ?string $reason = null): Payment
    {
        if ($payment->status === PaymentStatus::Completed) {
            throw new \InvalidArgumentException('Impossible d\'annuler un paiement déjà complété.');
        }

        $metadata = array_merge($payment->metadata ?? [], [
            'cancelled_by_admin' => $admin->id,
            'cancel_reason' => $reason ?? 'Annulé par l\'administrateur',
            'cancelled_at' => now()->toIso8601String(),
        ]);

        $payment->update([
            'status' => PaymentStatus::Failed,
            'metadata' => $metadata,
        ]);

        $payment->transactions()->update(['status' => TransactionStatus::Failed]);

        $this->activityLogService->log(
            'payment_cancelled',
            "Paiement {$payment->reference} annulé par l'admin",
            $admin,
            'warning',
            Payment::class,
            $payment->id,
            context: ['reason' => $reason]
        );

        return $payment->fresh(['user', 'reservation', 'transactions']);
    }

    private function logAction(
        string $action,
        string $message,
        User $admin,
        Payment $payment,
        string $level = 'info',
        array $context = []
    ): void {
        $this->activityLogService->log($action, $message, $admin, $level, Payment::class, $payment->id, context: $context);
        Log::info($message, array_merge(['payment_id' => $payment->id], $context));
    }
}
