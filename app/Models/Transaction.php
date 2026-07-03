<?php

namespace App\Models;

use App\Enums\TransactionStatus;
use App\Helpers\CurrencyHelper;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'payment_id', 'user_id', 'reservation_id',
        'type', 'amount', 'currency', 'phone',
        'transaction_labpay_id', 'labpay_reference', 'provider',
        'reference', 'status', 'message', 'metadata', 'payload',
    ];

    protected function casts(): array
    {
        return [
            'status' => TransactionStatus::class,
            'amount' => 'decimal:2',
            'metadata' => 'array',
            'payload' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Transaction $transaction): void {
            $transaction->currency = CurrencyHelper::CODE;
        });
    }

    public function isFinal(): bool
    {
        return in_array($this->status, [
            TransactionStatus::Success,
            TransactionStatus::Failed,
            TransactionStatus::Cancelled,
        ], true);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }
}
