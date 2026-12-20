<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['request_key', 'bank_sampah_id', 'nasabah_id', 'setoran_id', 'tanggal', 'jenis_mutasi', 'debit', 'kredit', 'saldo', 'status', 'dikonfirmasi_oleh', 'dikonfirmasi_pada', 'keterangan'])]
class SavingsEntry extends Model
{
    use HasFactory;

    protected $table = 'mutasi_tabungan';

    protected function casts(): array
    {
        return ['tanggal' => 'datetime', 'dikonfirmasi_pada' => 'datetime', 'kredit' => 'decimal:2', 'debit' => 'decimal:2', 'saldo' => 'decimal:2'];
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikonfirmasi_oleh');
    }
}
