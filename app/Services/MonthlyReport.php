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
        $deposits = Deposit::query()->accessibleTo($user)->whereIn('bank_sampah_id', $banks->modelKeys())->where('status', 'selesai')
            ->where('tanggal', '>=', $start)->where('tanggal', '<', $end);
        $totals = (clone $deposits)->select('bank_sampah_id')->selectRaw('COUNT(*) AS transaction_count, SUM(total_berat) AS weight, SUM(total_harga) AS amount')
            ->selectRaw("SUM(CASE WHEN metode_pembayaran = 'tunai' THEN total_harga ELSE 0 END) AS cash,
            SUM(CASE WHEN metode_pembayaran = 'tabungan' THEN total_harga ELSE 0 END) AS saved")->groupBy('bank_sampah_id')->get()->keyBy('bank_sampah_id');
        $detail = fn (string $table) => DB::table($table)->select('setoran_id', 'category', 'berat_kg');
        $categories = DB::query()->fromSub($detail('detail_setoran_sampah')->unionAll($detail('detail_setoran_non_nilai')), 'detail')
            ->join('setoran_sampah', 'setoran_sampah.id', '=', 'detail.setoran_id')
            ->whereIn('setoran_sampah.id', (clone $deposits)->select('id'))
            ->select('setoran_sampah.bank_sampah_id', 'detail.category')->selectRaw('SUM(berat_kg) AS weight')
            ->groupBy('setoran_sampah.bank_sampah_id', 'detail.category')->get()->groupBy('bank_sampah_id');
        $withdrawals = SavingsEntry::whereIn('bank_sampah_id', $banks->modelKeys())
            ->when($user->isResident(), fn ($query) => $query->where('nasabah_id', $user->customer?->id ?? 0))
            ->where('jenis_mutasi', 'pencairan')->where('status', 'berhasil')
            ->where('tanggal', '>=', $start)->where('tanggal', '<', $end)
            ->select('bank_sampah_id')->selectRaw('SUM(debit) AS withdrawn')->groupBy('bank_sampah_id')->pluck('withdrawn', 'bank_sampah_id');
        $processing = $user->isResident() ? collect() : DB::table('pengolahan_sampah')
            ->whereIn('bank_sampah_id', $banks->modelKeys())->where('tanggal', '>=', $start->toDateString())->where('tanggal', '<', $end->toDateString())
            ->select('bank_sampah_id')->selectRaw("SUM(CASE WHEN proses = 'tpa' THEN berat_kg ELSE 0 END) AS disposed, SUM(hasil_kompos_kg) AS compost")
            ->groupBy('bank_sampah_id')->get()->keyBy('bank_sampah_id');

        return $banks->map(function (Bank $bank) use ($totals, $categories, $processing, $withdrawals): array {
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
                'plastik' => $weights->get('plastik')?->weight ?? 0,
                'non_plastik' => $weights->get('non_plastik')?->weight ?? 0,
                'cash' => $total?->cash ?? 0,
                'saved' => $total?->saved ?? 0,
                'withdrawn' => $withdrawals->get($bank->id, 0),
                'disposed' => $processing->get($bank->id)?->disposed ?? 0,
                'compost' => $processing->get($bank->id)?->compost ?? 0,
            ];
        });
    }
}
