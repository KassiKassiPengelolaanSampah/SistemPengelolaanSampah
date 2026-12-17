<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportRequest;
use App\Models\Bank;
use App\Services\MonthlyReport;
use App\Services\MonthlyWorkbook;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(ReportRequest $request, MonthlyReport $report): View
    {
        $data = $request->validated();
        $month = $data['month'] ?? now()->format('Y-m');

        return view('reports.index', [
            'month' => $month,
            'rows' => $report->rows($request->user(), $month, isset($data['bank_id']) ? (int) $data['bank_id'] : null),
            'banks' => Bank::query()->receivingFor($request->user())->orderBy('nomor_induk')->get(),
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

    public function export(ReportRequest $request, MonthlyReport $report): StreamedResponse
    {
        $data = $request->validated();
        $month = $data['month'] ?? now()->format('Y-m');
        $rows = $report->rows($request->user(), $month, isset($data['bank_id']) ? (int) $data['bank_id'] : null);

        return response()->streamDownload(function () use ($rows, $month): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['Bulan', 'Kode bank', 'Bank penerima', 'Setoran', 'Organik kg', 'Plastik kg', 'Nonplastik kg', 'Residu kg', 'Diterima kg', 'Nilai sampah Rp', 'Tunai Rp', 'Ditabung Rp', 'Pencairan Rp', 'Ke TPA kg', 'Kompos kg'], ';', '"', '');
            foreach ($rows as $row) {
                $safeName = preg_match('/^[=+@\-\t\r\n]/', $row['bank']->name) ? "'".$row['bank']->name : $row['bank']->name;
                $safeCode = preg_match('/^[=+@\-\t\r\n]/', $row['bank']->code) ? "'".$row['bank']->code : $row['bank']->code;
                fputcsv($stream, [$month, $safeCode, $safeName, $row['count'], $row['organik'], $row['plastik'], $row['non_plastik'], $row['residu'], $row['weight'], $row['amount'], $row['cash'], $row['saved'], $row['withdrawn'], $row['disposed'], $row['compost']], ';', '"', '');
            }
            fclose($stream);
        }, 'rekap-kassi-kassi-'.$month.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
