<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['bank_sampah_id', 'tanggal', 'nama_pembeli', 'total_berat', 'total_harga', 'keterangan'])]
class WasteSale extends Model
{
    use HasFactory;

    protected $table = 'penjualan_sampah';

    protected function casts(): array
    {
        return ['tanggal' => 'datetime', 'total_berat' => 'decimal:3', 'total_harga' => 'decimal:2'];
    }
}
