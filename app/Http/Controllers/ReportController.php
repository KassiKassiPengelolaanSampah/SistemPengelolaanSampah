<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportRequest;
use App\Models\Bank;
use App\Services\MonthlyReport;
use App\Services\MonthlyWorkbook;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(ReportRequest $request, MonthlyReport $report): View
    {
        $month = $request->validated('month') ?? now()->format('Y-m');
        $rows = $report->rows($request->user(), $month, $request->integer('bank_id') ?: null);

        return view('reports.index', [
            'month' => $month,
            'rows' => $rows,
            'categoryRows' => $report->categoryTotals($rows),
            'banks' => $request->user()->isResident()
                ? Bank::query()->receivingFor($request->user())->orderBy('nomor_induk')->get()
                : collect(),
        ]);
    }

    public function excel(ReportRequest $request, MonthlyReport $report, MonthlyWorkbook $workbook): Response
    {
        $month = $request->validated('month') ?? now()->format('Y-m');
        $rows = $report->rows($request->user(), $month, $request->integer('bank_id') ?: null);

        return response($workbook->render($rows, $month, $request->user()), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="rekap-kassi-kassi-'.$month.'.xlsx"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
