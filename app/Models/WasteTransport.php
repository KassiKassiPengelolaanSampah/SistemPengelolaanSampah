<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['bank_sampah_id', 'tanggal_angkut', 'tujuan', 'keterangan'])]
class WasteTransport extends Model
{
    use HasFactory;

    protected $table = 'pengangkutan_sampah';

    protected function casts(): array
    {
        return ['tanggal_angkut' => 'datetime'];
    }
}
