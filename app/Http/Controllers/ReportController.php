<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportRequest;
use App\Models\Bank;
use App\Services\MonthlyReport;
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
            'banks' => Bank::query()->accessibleTo($request->user())->orderBy('nomor_induk')->get(),
        ]);
    }

    public function export(ReportRequest $request, MonthlyReport $report): StreamedResponse
    {
        $data = $request->validated();
        $month = $data['month'] ?? now()->format('Y-m');
        $rows = $report->rows($request->user(), $month, isset($data['bank_id']) ? (int) $data['bank_id'] : null);

        return response()->streamDownload(function () use ($rows, $month): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['Bulan', 'Kode bank', 'Bank penerima', 'Setoran', 'Organik kg', 'Anorganik kg', 'Residu kg', 'Diterima kg', 'Diangkut kg', 'Nilai sampah Rp'], ';', '"', '');
            foreach ($rows as $row) {
                $safeName = preg_match('/^[=+@\-\t\r\n]/', $row['bank']->name) ? "'".$row['bank']->name : $row['bank']->name;
                $safeCode = preg_match('/^[=+@\-\t\r\n]/', $row['bank']->code) ? "'".$row['bank']->code : $row['bank']->code;
                fputcsv($stream, [$month, $safeCode, $safeName, $row['count'], $row['organik'], $row['anorganik'], $row['residu'], $row['weight'], $row['transported'], $row['amount']], ';', '"', '');
            }
            fclose($stream);
        }, 'rekap-kassi-kassi-'.$month.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
