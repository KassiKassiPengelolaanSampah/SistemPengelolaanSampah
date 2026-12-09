<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    public function view(User $user, Customer $customer): bool
    {
        return $user->canAccessBank($customer->bank_id);
    }

    public function create(User $user): bool
    {
        return $user->role === 'pengelola';
    }

    public function update(User $user, Customer $customer): bool
    {
        return $user->role === 'pengelola' && $user->canAccessBank($customer->bank_id);
    }
}
