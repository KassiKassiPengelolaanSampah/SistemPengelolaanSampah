<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

#[Fillable(['bank_id', 'customer_id', 'recorded_by', 'deposited_at', 'notes', 'total_weight', 'total_amount', 'metode_pembayaran', 'status', 'request_key', 'request_hash'])]
class Deposit extends Model
{
    use HasFactory, MapsWasteAttributes;

    protected $table = 'setoran_sampah';

    private const COLUMN_NAMES = [
        'bank_id' => 'bank_sampah_id', 'customer_id' => 'nasabah_id', 'deposited_at' => 'tanggal',
        'notes' => 'keterangan', 'total_weight' => 'total_berat', 'total_amount' => 'total_harga',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'datetime', 'total_berat' => 'decimal:3', 'total_harga' => 'decimal:2'];
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'bank_sampah_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'nasabah_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(DepositItem::class, 'setoran_id');
    }

    public function nonValueItems(): HasMany
    {
        return $this->hasMany(NonValueDepositItem::class, 'setoran_id');
    }

    public function allItems(): Collection
    {
        return $this->items->toBase()->concat($this->nonValueItems);
    }

    public function scopeCompletedBetween(Builder $query, CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        return $query->where('status', 'selesai')->where('tanggal', '>=', $start)->where('tanggal', '<', $end);
    }

    public function scopeAccessibleTo(Builder $query, User $user): Builder
    {
        if ($user->isResident()) {
            return $query->where('nasabah_id', $user->customer?->id ?? 0);
        }

        return $query->whereIn('bank_sampah_id', Bank::query()->accessibleTo($user)->select('bank_sampah.id'));
    }
}
