<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['name', 'kategori_id', 'bernilai_jual', 'is_active', 'nama_jenis'])]
class WasteType extends Model
{
    use HasFactory, MapsWasteAttributes;

    protected $table = 'jenis_sampah';

    private const COLUMN_NAMES = ['name' => 'nama_jenis'];

    public const INORGANIC = ['plastik', 'non_plastik'];

    protected function casts(): array
    {
        return ['bernilai_jual' => 'boolean', 'is_active' => 'boolean'];
    }

    public function wasteCategory(): BelongsTo
    {
        return $this->belongsTo(WasteCategory::class, 'kategori_id');
    }

    public function getCategoryAttribute(): string
    {
        return $this->wasteCategory->kode;
    }
}
