<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportRequest;
use App\Models\Bank;
use App\Models\Customer;
use App\Models\Deposit;
use App\Services\MonthlyReport;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(ReportRequest $request, MonthlyReport $report): View
    {
        $user = $request->user();
        $month = $request->validated('month') ?? now()->format('Y-m');
        $rows = $report->rows($user, $month);

        return view('dashboard', [
            'month' => $month,
            'rows' => $rows,
            'bankCount' => Bank::query()->accessibleTo($user)->count(),
            'customerCount' => Customer::query()->accessibleTo($user)->count(),
            'recentDeposits' => Deposit::query()->accessibleTo($user)->with(['bank', 'customer'])->latest('deposited_at')->latest('id')->limit(5)->get(),
        ]);
    }
}
