<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ResidueReport
{
    /** @param list<int> $bankIds */
    public function query(array $bankIds): Builder
    {
        return DB::table('pengolahan_sampah as p')->leftJoin('jenis_sampah as j', 'j.id', '=', 'p.jenis_sampah_id')
            ->join('bank_sampah as b', 'b.id', '=', 'p.bank_sampah_id')
            ->where('p.proses', 'tpa')->whereIn('p.bank_sampah_id', $bankIds)
            ->select('p.tanggal', 'p.berat_kg', 'p.tujuan', 'p.keterangan', 'b.nama_bank_sampah', 'j.nama_jenis')
            ->latest('p.tanggal')->latest('p.id');
    }
}
