<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'address', 'rw', 'no_telepon', 'nomor_induk'])]
class Bank extends Model
{
    use HasFactory, MapsWasteAttributes;

    protected $table = 'bank_sampah';

    private const COLUMN_NAMES = ['code' => 'nomor_induk', 'name' => 'nama_bank_sampah', 'address' => 'alamat'];

    public static function nextCode(bool $lockForUpdate = false): string
    {
        $codes = static::query()->where('nomor_induk', 'like', 'BS-%')
            ->when($lockForUpdate, fn (Builder $query) => $query->lockForUpdate())
            ->pluck('nomor_induk');

        $highestNumber = 0;
        foreach ($codes as $code) {
            if (preg_match('/\ABS-([0-9]+)\z/i', $code, $matches)) {
                $highestNumber = max($highestNumber, (int) $matches[1]);
            }
        }

        return sprintf('BS-%02d', $highestNumber + 1);
    }

    public function nextCustomerNumber(): string
    {
        $prefix = preg_match('/\A([A-Z]{2})-([0-9]{1,4})\z/i', $this->code ?? '', $parts)
            ? strtoupper($parts[1]).$parts[2]
            : sprintf('B%02d', $this->id);

        $sequence = $this->customers()->count() + 1;
        do {
            $number = sprintf('%s-%03d', $prefix, $sequence++);
        } while (Customer::where('no_induk', $number)->exists());

        return $number;
    }

    public function registrationRw(): ?string
    {
        return preg_match('/\A[0-9]{1,3}\z/', $this->rw ?? '') === 1 ? $this->rw : null;
    }

    public function managers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'bank_sampah_user', 'bank_sampah_id', 'user_id')->withTimestamps();
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class, 'bank_sampah_id');
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(Deposit::class, 'bank_sampah_id');
    }

    public function scopeReceivingFor(Builder $query, User $user): Builder
    {
        if ($user->isResident()) {
            return $query->whereIn('id', Deposit::query()->accessibleTo($user)->select('bank_sampah_id'));
        }

        return $query->accessibleTo($user);
    }

    public function scopeAccessibleTo(Builder $query, User $user): Builder
    {
        return $user->canViewAllBanks() ? $query : $query->whereHas('managers', fn (Builder $managers) => $managers->whereKey($user->id)->where('role', 'pengelola'));
    }
}
