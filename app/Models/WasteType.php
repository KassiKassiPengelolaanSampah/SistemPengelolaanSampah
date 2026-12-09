<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'category', 'price_per_kg', 'is_active'])]
class WasteType extends Model
{
    use HasFactory;

    public const CATEGORIES = ['organik', 'anorganik', 'residu'];

    protected function casts(): array
    {
        return ['price_per_kg' => 'decimal:2', 'is_active' => 'boolean'];
    }
}
