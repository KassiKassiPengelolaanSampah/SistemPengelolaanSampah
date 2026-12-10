<?php

namespace App\Services;

use App\Models\Bank;
use App\Models\Deposit;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MonthlyReport
{
    public function rows(User $user, string $month, ?int $bankId = null): Collection
    {
        $start = CarbonImmutable::createFromFormat('!Y-m', $month);
        $end = $start->addMonth();
        $banks = Bank::query()->accessibleTo($user)->when($bankId, fn ($query) => $query->whereKey($bankId))->orderBy('nomor_induk')->get();
        $deposits = Deposit::query()->whereIn('bank_sampah_id', $banks->modelKeys())->where('status', 'selesai')
            ->where('tanggal', '>=', $start)->where('tanggal', '<', $end);
        $totals = (clone $deposits)->select('bank_sampah_id')->selectRaw('COUNT(*) AS transaction_count, SUM(total_berat) AS weight, SUM(total_harga) AS amount')->groupBy('bank_sampah_id')->get()->keyBy('bank_sampah_id');
        $detail = fn (string $table) => DB::table($table)->select('setoran_id', 'category', 'berat_kg');
        $categories = DB::query()->fromSub($detail('detail_setoran_sampah')->unionAll($detail('detail_setoran_non_nilai')), 'detail')
            ->join('setoran_sampah', 'setoran_sampah.id', '=', 'detail.setoran_id')
            ->whereIn('setoran_sampah.id', (clone $deposits)->select('id'))
            ->select('setoran_sampah.bank_sampah_id', 'detail.category')->selectRaw('SUM(berat_kg) AS weight')
            ->groupBy('setoran_sampah.bank_sampah_id', 'detail.category')->get()->groupBy('bank_sampah_id');
        $transport = DB::table('pengangkutan_sampah')->join('detail_pengangkutan_sampah', 'pengangkutan_id', '=', 'pengangkutan_sampah.id')
            ->whereIn('bank_sampah_id', $banks->modelKeys())->where('tanggal_angkut', '>=', $start)->where('tanggal_angkut', '<', $end)
            ->select('bank_sampah_id')->selectRaw('SUM(berat_kg) AS weight')->groupBy('bank_sampah_id')->pluck('weight', 'bank_sampah_id');

        return $banks->map(function (Bank $bank) use ($totals, $categories, $transport): array {
            $total = $totals->get($bank->id);
            $weights = $categories->get($bank->id, collect())->keyBy('category');

            return [
                'bank' => $bank,
                'count' => (int) ($total?->transaction_count ?? 0),
                'organik' => $weights->get('organik')?->weight ?? 0,
                'anorganik' => ($weights->get('plastik')?->weight ?? 0) + ($weights->get('non_plastik')?->weight ?? 0),
                'residu' => $weights->get('residu')?->weight ?? 0,
                'weight' => $total?->weight ?? 0,
                'amount' => $total?->amount ?? 0,
                'transported' => $transport->get($bank->id, 0),
            ];
        });
    }
}
