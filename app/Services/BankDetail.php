<?php

namespace App\Services;

use App\Models\Bank;
use App\Models\Deposit;
use App\Models\SavingsEntry;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class BankDetail
{
    public function __construct(private MonthlyReport $report, private BookB $book, private ResidueReport $residue) {}

    /** @return array<string, mixed> */
    public function data(Bank $bank, User $user, string $tab, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $deposits = Deposit::query()->where('bank_sampah_id', $bank->id)->completedBetween($start, $end);
        $ledger = SavingsEntry::query()->where('mutasi_tabungan.bank_sampah_id', $bank->id)
            ->where('status', 'berhasil')->where('tanggal', '<', $end);

        return match ($tab) {
            'customers' => ['customers' => $bank->customers()
                ->withCount(['deposits' => fn (Builder $query) => $query->where('bank_sampah_id', $bank->id)->completedBetween($start, $end)])
                ->orderBy('nama')->orderBy('id')->paginate(20)->withQueryString()],
            'deposits' => ['deposits' => $deposits->with('customer', 'bank')
                ->latest('tanggal')->latest('id')->paginate(20)->withQueryString()],
            'book-b' => ['rows' => $this->book->between($user, $start, $end, $bank->id)->paginate(30)->withQueryString()],
            'residue' => ['records' => $this->residue->query([$bank->id])
                ->where('p.tanggal', '>=', $start->toDateString())->where('p.tanggal', '<', $end->toDateString())
                ->paginate(20)->withQueryString()],
            'savings' => [
                'balance' => $this->balance($ledger),
                'entries' => $ledger->join('nasabah', 'nasabah.id', '=', 'mutasi_tabungan.nasabah_id')
                    ->select('mutasi_tabungan.*', 'nasabah.nama')->where('tanggal', '>=', $start)
                    ->latest('tanggal')->latest('mutasi_tabungan.id')->paginate(20)->withQueryString(),
            ],
            'reports' => ['rows' => $this->report->byMonth($user, $bank, $start, $end)],
            'summary' => [
                'rows' => $this->report->byMonth($user, $bank, $start, $end),
                'balance' => $this->balance($ledger),
                'trend' => $this->trend($deposits, $start, $end),
            ],
        };
    }

    private function balance(Builder $ledger): float
    {
        $latest = (clone $ledger)->selectRaw('MAX(id)')->groupBy('nasabah_id');

        return (float) SavingsEntry::whereIn('id', $latest)->sum('saldo');
    }

    /** @return Collection<int, array{label: string, weight: float, count: int}> */
    private function trend(Builder $deposits, CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        [$unit, $format, $label, $length] = match (true) {
            $end->equalTo($start->addDay()) => ['hour', 'Y-m-d H', 'H:i', 13],
            $end->equalTo($start->addMonth()) => ['day', 'Y-m-d', 'd', 10],
            default => ['month', 'Y-m', 'M', 7],
        };
        $totals = $deposits->selectRaw("SUBSTR(tanggal, 1, $length) AS bucket, SUM(total_berat) AS weight, COUNT(*) AS transactions")
            ->groupBy('bucket')->get()->keyBy('bucket');
        $trend = collect();
        for ($time = $start; $time < $end; $time = $time->addUnit($unit)) {
            $total = $totals->get($time->format($format));
            $trend->push([
                'label' => $time->translatedFormat($label),
                'weight' => (float) ($total?->weight ?? 0),
                'count' => (int) ($total?->transactions ?? 0),
            ]);
        }

        return $trend;
    }
}
