<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['waste_type_id', 'item_name', 'category', 'weight_kg', 'price_per_kg', 'subtotal'])]
class DepositItem extends Model
{
    use HasFactory, MapsWasteAttributes;

    protected $table = 'detail_setoran_sampah';

    private const COLUMN_NAMES = ['deposit_id' => 'setoran_id', 'waste_type_id' => 'jenis_sampah_id', 'weight_kg' => 'berat_kg', 'price_per_kg' => 'harga_per_kg'];

    protected function casts(): array
    {
        return ['berat_kg' => 'decimal:3', 'harga_per_kg' => 'decimal:2', 'subtotal' => 'decimal:2'];
    }

    public function deposit(): BelongsTo
    {
        return $this->belongsTo(Deposit::class, 'setoran_id');
    }

    public function wasteType(): BelongsTo
    {
        return $this->belongsTo(WasteType::class, 'jenis_sampah_id');
    }
}
