<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportRequest;
use App\Models\Bank;
use App\Models\WasteType;
use App\Services\BookB;
use App\Services\BookBWorkbook;
use Illuminate\Http\Response;
use Illuminate\View\View;

class BookBController extends Controller
{
    public function index(ReportRequest $request, BookB $book): View
    {
        $data = $request->validated();
        $month = $data['month'] ?? now()->format('Y-m');

        return view('reports.book-b', [
            'month' => $month,
            'rows' => $book->query($request->user(), $month, $data['bank_id'] ?? null, $data['type_id'] ?? null, $data['search'] ?? null)->paginate(30)->withQueryString(),
            'banks' => Bank::query()->accessibleTo($request->user())->orderBy('nomor_induk')->get(),
            'types' => $request->user()->role === 'pengelola' ? null : WasteType::availableTo($request->user())->whereHas('wasteCategory', fn ($query) => $query->whereIn('kode', WasteType::INORGANIC))->orderBy('nama_jenis')->get(),
        ]);
    }

    public function export(ReportRequest $request, BookB $book, BookBWorkbook $workbook): Response
    {
        $data = $request->validated();
        $month = $data['month'] ?? now()->format('Y-m');
        $query = $book->query($request->user(), $month, $data['bank_id'] ?? null, $data['type_id'] ?? null, $data['search'] ?? null);

        $bank = isset($data['bank_id'])
            ? Bank::query()->accessibleTo($request->user())->findOrFail($data['bank_id'])->name
            : 'Semua bank dalam akses';
        $type = isset($data['type_id'])
            ? WasteType::availableTo($request->user())->whereHas('wasteCategory', fn ($query) => $query->whereIn('kode', WasteType::INORGANIC))->findOrFail($data['type_id'])->name
            : ($data['search'] ?? 'Semua jenis');

        return response($workbook->render($query->cursor(), $month, $bank, $type), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="buku-b-'.$month.'.xlsx"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
