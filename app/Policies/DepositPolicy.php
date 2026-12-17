<?php

namespace App\Policies;

use App\Models\Deposit;
use App\Models\User;

class DepositPolicy
{
    public function view(User $user, Deposit $deposit): bool
    {
        if ($user->isResident()) {
            return $user->customer?->id === $deposit->nasabah_id;
        }

        return $user->canAccessBank($deposit->bank_id);
    }

    public function create(User $user): bool
    {
        return $user->role === 'pengelola';
    }
}
