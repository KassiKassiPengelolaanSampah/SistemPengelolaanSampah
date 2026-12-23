<?php

namespace App\Providers;

use App\Models\User;
use App\Models\WasteType;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define('access-portal', fn (User $user): bool => $user->canAccessPortal());
        Gate::define('staff', fn (User $user): bool => $user->canViewAllBanks() || $user->role === 'pengelola');
        Gate::define('manage-master', fn (User $user): bool => $user->isKelurahan());
        Gate::define('edit-type', fn (User $user, WasteType $type): bool => $user->isKelurahan()
            || ($user->role === 'pengelola' && $type->bank_sampah_id && $user->canAccessBank($type->bank_sampah_id)));
        Gate::define('manage-catalog', fn (User $user): bool => $user->isKelurahan() || ($user->role === 'pengelola' && $user->banks()->exists()));
        Paginator::useTailwind();
    }
}
