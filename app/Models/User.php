<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const PORTAL_ROLES = ['kelurahan', 'pengelola', 'masyarakat'];

    protected $attributes = ['role' => 'pengelola'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed'];
    }

    public function banks(): BelongsToMany
    {
        return $this->belongsToMany(Bank::class, 'bank_sampah_user', 'user_id', 'bank_sampah_id')->withTimestamps();
    }

    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class);
    }

    public function isResident(): bool
    {
        return $this->role === 'masyarakat';
    }

    public static function normalizePhone(string $phone): string
    {
        return preg_replace('/^([+]62|62)/', '0', trim($phone));
    }

    public function isKelurahan(): bool
    {
        return $this->role === 'kelurahan';
    }

    public function canAccessPortal(): bool
    {
        return $this->login_disabled_at === null && in_array($this->role, self::PORTAL_ROLES, true);
    }

    public function canViewAllBanks(): bool
    {
        return $this->isKelurahan();
    }

    public function canAccessBank(int $bankId): bool
    {
        return $this->canViewAllBanks() || ($this->role === 'pengelola' && $this->banks()->whereKey($bankId)->exists());
    }
}
