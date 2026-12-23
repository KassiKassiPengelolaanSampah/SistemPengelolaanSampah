<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportRequest;
use App\Models\Bank;
use App\Models\Customer;
use App\Models\Deposit;
use App\Services\MonthlyReport;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(ReportRequest $request, MonthlyReport $report): View
    {
        $user = $request->user();
        $month = $request->validated('month') ?? now()->format('Y-m');
        $bankId = $request->integer('bank_id') ?: null;
        $rows = $report->rows($user, $month, $bankId);

        return view('dashboard', [
            'month' => $month,
            'customerCount' => $user->isResident() ? null : Customer::query()->accessibleTo($user)
                ->whereIn('bank_sampah_id', $rows->pluck('bank.id'))->count(),
            'rows' => $rows,
            'categoryRows' => $report->categoryTotals($rows),
            'banks' => Bank::query()->receivingFor($user)->orderBy('nomor_induk')->get(),
            'recentDeposits' => Deposit::query()->accessibleTo($user)->with(['bank', 'customer'])
                ->whereIn('bank_sampah_id', $rows->pluck('bank.id'))->where('tanggal', '>=', $month.'-01')
                ->where('tanggal', '<', CarbonImmutable::createFromFormat('!Y-m', $month)->addMonth())->latest('tanggal')->latest('id')->limit(5)->get(),
        ]);
    }
}
