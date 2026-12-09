<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['bank_id', 'customer_id', 'recorded_by', 'deposited_at', 'notes', 'total_weight', 'total_amount'])]
class Deposit extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['deposited_at' => 'date', 'total_weight' => 'decimal:3', 'total_amount' => 'decimal:2'];
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(DepositItem::class);
    }

    public function scopeAccessibleTo(Builder $query, User $user): Builder
    {
        return $query->whereIn('bank_id', Bank::query()->accessibleTo($user)->select('banks.id'));
    }
}
