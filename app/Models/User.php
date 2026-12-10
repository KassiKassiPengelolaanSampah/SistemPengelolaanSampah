<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = ['role' => 'pengelola'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed'];
    }

    public function banks(): BelongsToMany
    {
        return $this->belongsToMany(Bank::class, 'bank_sampah_user', 'user_id', 'bank_sampah_id')->withTimestamps();
    }

    public function isKelurahan(): bool
    {
        return $this->role === 'kelurahan';
    }

    public function isSystemAdmin(): bool
    {
        return $this->role === 'admin_sistem';
    }

    public function canViewAllBanks(): bool
    {
        return $this->isKelurahan() || $this->isSystemAdmin();
    }

    public function canAccessBank(int $bankId): bool
    {
        return $this->canViewAllBanks() || ($this->role === 'pengelola' && $this->banks()->whereKey($bankId)->exists());
    }
}
