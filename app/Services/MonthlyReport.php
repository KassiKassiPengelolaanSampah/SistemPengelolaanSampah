<?php

namespace App\Services;

use App\Models\Bank;
use App\Models\Deposit;
use App\Models\SavingsEntry;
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
        $banks = Bank::query()->receivingFor($user)->when($bankId, fn ($query) => $query->whereKey($bankId))->orderBy('nomor_induk')->get();

        return $this->aggregate($user, $banks, $start, $end, false);
    }

    public function byMonth(User $user, Bank $bank, CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        $banks = Bank::query()->accessibleTo($user)->whereKey($bank->id)->get();

        return $this->aggregate($user, $banks, $start, $end, true);
    }

    private function aggregate(User $user, Collection $banks, CarbonImmutable $start, CarbonImmutable $end, bool $byMonth): Collection
    {
        $key = $byMonth ? 'SUBSTR(tanggal, 1, 7)' : 'bank_sampah_id';
        $deposits = Deposit::query()->accessibleTo($user)->whereIn('bank_sampah_id', $banks->modelKeys())->completedBetween($start, $end);
        $totals = (clone $deposits)->selectRaw($key.' AS report_key')->selectRaw('COUNT(*) AS transaction_count, SUM(total_berat) AS weight, SUM(total_harga) AS amount')
            ->selectRaw("SUM(CASE WHEN metode_pembayaran = 'tunai' THEN total_harga ELSE 0 END) AS cash,
            SUM(CASE WHEN metode_pembayaran = 'tabungan' THEN total_harga ELSE 0 END) AS saved")->groupBy('report_key')->get()->keyBy('report_key');
        $detail = fn (string $table) => DB::table($table)->select('setoran_id', 'category', 'berat_kg');
        $categories = DB::query()->fromSub($detail('detail_setoran_sampah')->unionAll($detail('detail_setoran_non_nilai')), 'detail')
            ->join('setoran_sampah', 'setoran_sampah.id', '=', 'detail.setoran_id')
            ->whereIn('setoran_sampah.id', (clone $deposits)->select('id'))
            ->selectRaw($key.' AS report_key')->addSelect('detail.category')->selectRaw('SUM(berat_kg) AS weight')
            ->groupBy('report_key', 'detail.category')->get()->groupBy('report_key');
        $withdrawals = SavingsEntry::whereIn('bank_sampah_id', $banks->modelKeys())
            ->when($user->isResident(), fn ($query) => $query->where('nasabah_id', $user->customer?->id ?? 0))
            ->where('jenis_mutasi', 'pencairan')->where('status', 'berhasil')
            ->where('tanggal', '>=', $start)->where('tanggal', '<', $end)
            ->selectRaw($key.' AS report_key')->selectRaw('SUM(debit) AS withdrawn')->groupBy('report_key')->pluck('withdrawn', 'report_key');
        $disposed = $user->isResident() ? collect() : DB::table('pengolahan_sampah')
            ->where('proses', 'tpa')->whereIn('bank_sampah_id', $banks->modelKeys())
            ->where('tanggal', '>=', $start->toDateString())->where('tanggal', '<', $end->toDateString())
            ->selectRaw($key.' AS report_key')->selectRaw('SUM(berat_kg) AS weight')
            ->groupBy('report_key')->pluck('weight', 'report_key');

        $groups = $banks->keyBy('id');
        if ($byMonth && $banks->isNotEmpty()) {
            $groups = collect();
            for ($month = $start->startOfMonth(); $month < $end; $month = $month->addMonth()) {
                $groups->put($month->format('Y-m'), $banks->first());
            }
        }

        return $groups->map(function (Bank $bank, int|string $group) use ($totals, $categories, $disposed, $withdrawals, $byMonth): array {
            $total = $totals->get($group);
            $weights = $categories->get($group, collect())->keyBy('category');

            return [
                'bank' => $bank,
                'month' => $byMonth ? $group : null,
                'count' => (int) ($total?->transaction_count ?? 0),
                'organik' => $weights->get('organik')?->weight ?? 0,
                'anorganik' => ($weights->get('plastik')?->weight ?? 0) + ($weights->get('non_plastik')?->weight ?? 0),
                'residu' => $weights->get('residu')?->weight ?? 0,
                'weight' => $total?->weight ?? 0,
                'amount' => $total?->amount ?? 0,
                'plastik' => $weights->get('plastik')?->weight ?? 0,
                'non_plastik' => $weights->get('non_plastik')?->weight ?? 0,
                'cash' => $total?->cash ?? 0,
                'saved' => $total?->saved ?? 0,
                'withdrawn' => $withdrawals->get($group, 0),
                'disposed' => $disposed->get($group, 0),
            ];
        })->values();
    }
}
