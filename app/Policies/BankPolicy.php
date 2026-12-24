<?php

namespace App\Policies;

use App\Models\Bank;
use App\Models\User;

class BankPolicy
{
    public function view(User $user, Bank $bank): bool
    {
        return $user->canAccessBank($bank->id);
    }

    public function create(User $user): bool
    {
        return $user->isKelurahan();
    }

    public function update(User $user, Bank $bank): bool
    {
        return $user->canAccessBank($bank->id);
    }
}
