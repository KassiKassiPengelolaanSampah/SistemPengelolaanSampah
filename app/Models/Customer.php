<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['no_kk', 'bank_id', 'name', 'address', 'phone', 'rt', 'rw', 'no_induk', 'jumlah_anggota_kk', 'bank_sampah_id', 'nama'])]
class Customer extends Model
{
    use HasFactory, MapsWasteAttributes;

    protected $table = 'nasabah';

    private const COLUMN_NAMES = ['bank_id' => 'bank_sampah_id', 'name' => 'nama', 'address' => 'alamat', 'phone' => 'no_telepon'];

    public function account(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'bank_sampah_id');
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(Deposit::class, 'nasabah_id');
    }

    public function depositSelectionToken(User $manager): string
    {
        return hash_hmac('sha256', "deposit:{$manager->id}:{$this->id}:{$this->bank_id}:{$this->name}", config('app.key'));
    }

    public function scopeAccessibleTo(Builder $query, User $user): Builder
    {
        return $query->whereIn('bank_sampah_id', Bank::query()->accessibleTo($user)->select('bank_sampah.id'));
    }
}
