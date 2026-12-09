<?php

namespace App\Policies;

use App\Models\Deposit;
use App\Models\User;

class DepositPolicy
{
    public function view(User $user, Deposit $deposit): bool
    {
        return $user->canAccessBank($deposit->bank_id);
    }

    public function create(User $user): bool
    {
        return $user->role === 'pengelola';
    }
}
