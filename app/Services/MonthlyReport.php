<?php

namespace App\Services;

use App\Models\Bank;
use App\Models\Deposit;
use App\Models\DepositItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class MonthlyReport
{
    /** @return Collection<int, array<string, mixed>> */
    public function rows(User $user, string $month, ?int $bankId = null): Collection
    {
        $start = CarbonImmutable::createFromFormat('!Y-m', $month)->startOfMonth();
        $end = $start->endOfMonth();
        $banks = Bank::query()->accessibleTo($user)->when($bankId, fn (Builder $query) => $query->whereKey($bankId))->orderBy('code')->get();
        $deposits = Deposit::query()->accessibleTo($user)->whereBetween('deposited_at', [$start->toDateString(), $end->toDateString()]);
        $totals = (clone $deposits)->select('bank_id')->selectRaw('COUNT(*) AS transaction_count, SUM(total_weight) AS weight, SUM(total_amount) AS amount')->groupBy('bank_id')->get()->keyBy('bank_id');
        $categories = DepositItem::query()->join('deposits', 'deposits.id', '=', 'deposit_items.deposit_id')
            ->whereIn('deposits.id', (clone $deposits)->select('deposits.id'))
            ->select('deposits.bank_id', 'deposit_items.category')
            ->selectRaw('SUM(deposit_items.weight_kg) AS weight')
            ->groupBy('deposits.bank_id', 'deposit_items.category')->get()->groupBy('bank_id');

        return $banks->map(function (Bank $bank) use ($totals, $categories): array {
            $total = $totals->get($bank->id);
            $weights = $categories->get($bank->id, collect())->keyBy('category');

            return [
                'bank' => $bank,
                'count' => (int) ($total?->transaction_count ?? 0),
                'organik' => (string) ($weights->get('organik')?->weight ?? '0'),
                'anorganik' => (string) ($weights->get('anorganik')?->weight ?? '0'),
                'residu' => (string) ($weights->get('residu')?->weight ?? '0'),
                'weight' => (string) ($total?->weight ?? '0'),
                'amount' => (string) ($total?->amount ?? '0'),
            ];
        });
    }
}
