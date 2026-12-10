<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['bank_sampah_id', 'jenis_sampah_id', 'harga_per_kg', 'berlaku_mulai', 'berlaku_sampai'])]
class WastePrice extends Model
{
    use HasFactory;

    protected $table = 'harga_sampah';

    protected function casts(): array
    {
        return ['harga_per_kg' => 'decimal:2'];
    }
}
