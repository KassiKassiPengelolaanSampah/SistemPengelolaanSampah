<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['bank_sampah_id', 'name', 'kategori_id', 'bernilai_jual', 'is_active', 'nama_jenis'])]
class WasteType extends Model
{
    use HasFactory, MapsWasteAttributes;

    protected $table = 'jenis_sampah';

    private const COLUMN_NAMES = ['name' => 'nama_jenis'];

    public const INORGANIC = ['plastik', 'non_plastik'];

    public const COMMON_NAMES = [
        'plastik' => ['botol', 'plastik'],
        'non_plastik' => ['kardus', 'kaleng', 'kertas', 'aluminium', 'koran', 'tembaga'],
    ];

    protected function casts(): array
    {
        return ['bernilai_jual' => 'boolean', 'is_active' => 'boolean'];
    }

    public function scopeAvailableTo(Builder $query, User $user): Builder
    {
        return $query->where(fn (Builder $types) => $types->whereNull('bank_sampah_id')
            ->orWhereIn('bank_sampah_id', Bank::query()->accessibleTo($user)->select('bank_sampah.id')));
    }

    public function usableAt(int $bankId): bool
    {
        return $this->bank_sampah_id === null || $this->bank_sampah_id === $bankId;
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
