<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['kode', 'nama_kategori'])]
class WasteCategory extends Model
{
    use HasFactory;

    protected $table = 'kategori_sampah';
}
