<?php

namespace App\Providers;

use App\Models\User;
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
        Gate::define('manage-master', fn (User $user): bool => $user->isSystemAdmin());
        Gate::define('manage-catalog', fn (User $user): bool => $user->isSystemAdmin() || ($user->role === 'pengelola' && $user->banks()->exists()));
        Paginator::useTailwind();
    }
}
