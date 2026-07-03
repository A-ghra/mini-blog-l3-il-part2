<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference', 'vehicle_id', 'client_id', 'owner_id',
        'start_date', 'end_date', 'days', 'daily_rate',
        'total_amount', 'deposit_amount', 'status', 'notes', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ReservationStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'daily_rate' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
            'cancelled_at' => 'datetime',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function contract(): HasOne
    {
        return $this->hasOne(Contract::class);
    }

    public function deposit(): HasOne
    {
        return $this->hasOne(Deposit::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Caution payable en CDF (valeur numérique fiable pour comparaisons).
     */
    public function depositAmountCdf(): float
    {
        $deposit = $this->deposit_amount;

        if ($deposit !== null && (float) $deposit > 0) {
            return round((float) $deposit, 2);
        }

        return round((float) ($this->vehicle?->deposit_amount ?? 0), 2);
    }

    public function canPayAmount(float $amount): bool
    {
        $normalized = round($amount, 2);

        return $normalized >= 1 && $normalized <= $this->depositAmountCdf();
    }

    public function amountExceedsDepositMessage(): string
    {
        $max = number_format($this->depositAmountCdf(), 0, ',', ' ');

        return "Montant invalide : il doit être inférieur ou égal à la caution ({$max} CDF).";
    }
}
