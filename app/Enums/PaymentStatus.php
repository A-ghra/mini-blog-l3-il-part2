<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Completed = 'completed';
    case Failed = 'failed';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente',
            self::Processing => 'En traitement',
            self::Completed => 'Complété',
            self::Failed => 'Échoué',
            self::Refunded => 'Remboursé',
        };
    }
}
