<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['waste_type_id', 'item_name', 'category', 'weight_kg', 'price_per_kg', 'subtotal'])]
class DepositItem extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['weight_kg' => 'decimal:3', 'price_per_kg' => 'decimal:2', 'subtotal' => 'decimal:2'];
    }

    public function deposit(): BelongsTo
    {
        return $this->belongsTo(Deposit::class);
    }

    public function wasteType(): BelongsTo
    {
        return $this->belongsTo(WasteType::class);
    }
}
