<?php

namespace App\Enums;

enum ReservationStatus: string
{
    case Pending = 'pending';
    case DepositPaid = 'deposit_paid';
    case Confirmed = 'confirmed';
    case Active = 'active';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente',
            self::DepositPaid => 'Caution payée',
            self::Confirmed => 'Confirmée',
            self::Active => 'En cours',
            self::Completed => 'Terminée',
            self::Cancelled => 'Annulée',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::DepositPaid => 'info',
            self::Confirmed => 'primary',
            self::Active => 'success',
            self::Completed => 'secondary',
            self::Cancelled => 'danger',
        };
    }
}
