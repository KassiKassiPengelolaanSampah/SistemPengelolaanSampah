<?php

namespace App\Services;

use App\Models\Deposit;
use App\Models\User;
use App\Models\WasteType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class BookB
{
    public function query(User $user, string $month, ?int $bankId, ?int $typeId, ?string $search = null): Builder
    {
        $start = CarbonImmutable::createFromFormat('!Y-m', $month);

        return $this->between($user, $start, $start->addMonth(), $bankId, $typeId, $search);
    }

    public function between(User $user, CarbonImmutable $start, CarbonImmutable $end, ?int $bankId, ?int $typeId = null, ?string $search = null): Builder
    {
        $deposits = Deposit::query()->accessibleTo($user)->completedBetween($start, $end)
            ->when($bankId, fn ($query) => $query->where('bank_sampah_id', $bankId))->select('id');

        $details = function (string $table, bool $priced) use ($deposits, $typeId): Builder {
            return DB::table($table)->join('setoran_sampah', 'setoran_sampah.id', '=', "$table.setoran_id")
                ->whereIn('setoran_sampah.id', $deposits)
                ->whereIn("$table.category", WasteType::INORGANIC)
                ->when($typeId, fn (Builder $query) => $query->where("$table.jenis_sampah_id", $typeId))
                ->select('setoran_sampah.bank_sampah_id', "$table.jenis_sampah_id", "$table.category", "$table.item_name", "$table.berat_kg")
                ->selectRaw('DATE(setoran_sampah.tanggal) AS tanggal')
                ->selectRaw($priced ? "$table.harga_per_kg, $table.subtotal" : 'NULL AS harga_per_kg, 0 AS subtotal');
        };

        return DB::query()->fromSub($details('detail_setoran_sampah', true)->unionAll($details('detail_setoran_non_nilai', false)), 'rincian')
            ->join('bank_sampah', 'bank_sampah.id', '=', 'rincian.bank_sampah_id')
            ->when($search !== null, fn (Builder $query) => $query->whereRaw(
                "LOWER(rincian.item_name) LIKE LOWER(?) ESCAPE '!'",
                ['%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%']
            ))
            ->select('rincian.bank_sampah_id', 'bank_sampah.nama_bank_sampah', 'tanggal', 'jenis_sampah_id', 'harga_per_kg')
            ->addSelect('item_name')
            ->selectRaw('SUM(berat_kg) AS berat_kg, SUM(subtotal) AS subtotal')
            ->groupBy('category', 'item_name', 'rincian.bank_sampah_id', 'bank_sampah.nama_bank_sampah', 'tanggal', 'jenis_sampah_id', 'harga_per_kg')
            ->orderBy('tanggal')->orderBy('rincian.bank_sampah_id')->orderBy('jenis_sampah_id')->orderBy('harga_per_kg')->orderBy('item_name')->orderBy('category');
    }
}
