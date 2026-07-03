<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    public function view(User $user, Reservation $reservation): bool
    {
        return $user->isAdmin()
            || $user->isManager()
            || $reservation->client_id === $user->id
            || $reservation->owner_id === $user->id;
    }

    public function update(User $user, Reservation $reservation): bool
    {
        return $user->isAdmin() || $user->isManager();
    }
}
