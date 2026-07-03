<?php

namespace App\Enums;

enum VehicleStatus: string
{
    case Available = 'available';
    case Rented = 'rented';
    case Maintenance = 'maintenance';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Disponible',
            self::Rented => 'Loué',
            self::Maintenance => 'Maintenance',
            self::Inactive => 'Inactif',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::Rented => 'warning',
            self::Maintenance => 'info',
            self::Inactive => 'secondary',
        };
    }
}
