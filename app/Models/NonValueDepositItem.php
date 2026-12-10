<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['waste_type_id', 'item_name', 'category', 'weight_kg', 'keterangan'])]
class NonValueDepositItem extends Model
{
    use HasFactory, MapsWasteAttributes;

    protected $table = 'detail_setoran_non_nilai';

    private const COLUMN_NAMES = ['waste_type_id' => 'jenis_sampah_id', 'weight_kg' => 'berat_kg'];

    protected function casts(): array
    {
        return ['berat_kg' => 'decimal:3'];
    }
}
