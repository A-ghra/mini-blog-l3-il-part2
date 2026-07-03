<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    public function view(User $user, Transaction $transaction): bool
    {
        return $user->isAdmin()
            || $user->isManager()
            || $transaction->user_id === $user->id;
    }
}
