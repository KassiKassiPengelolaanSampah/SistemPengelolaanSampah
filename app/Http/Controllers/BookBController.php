<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportRequest;
use App\Models\Bank;
use App\Models\WasteType;
use App\Services\BookB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookBController extends Controller
{
    public function index(ReportRequest $request, BookB $book): View
    {
        $data = $request->validated();
        $month = $data['month'] ?? now()->format('Y-m');

        return view('reports.book-b', [
            'month' => $month,
            'rows' => $book->query($request->user(), $month, $data['bank_id'] ?? null, $data['type_id'] ?? null)->paginate(30)->withQueryString(),
            'banks' => Bank::query()->accessibleTo($request->user())->orderBy('nomor_induk')->get(),
            'types' => WasteType::availableTo($request->user())->whereHas('wasteCategory', fn ($query) => $query->whereIn('kode', WasteType::INORGANIC))->orderBy('nama_jenis')->get(),
        ]);
    }

    public function export(ReportRequest $request, BookB $book): StreamedResponse
    {
        $data = $request->validated();
        $month = $data['month'] ?? now()->format('Y-m');
        $query = $book->query($request->user(), $month, $data['bank_id'] ?? null, $data['type_id'] ?? null);

        return response()->streamDownload(function () use ($query): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['Tanggal', 'Bank', 'Jenis', 'Berat kg', 'Harga per kg Rp', 'Subtotal Rp'], ';', '"', '');
            foreach ($query->cursor() as $row) {
                fputcsv($stream, [$row->tanggal, $this->csvText($row->nama_bank_sampah), $this->csvText($row->item_name), $row->berat_kg, $row->harga_per_kg, $row->subtotal], ';', '"', '');
            }
            fclose($stream);
        }, "buku-b-$month.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function csvText(string $text): string
    {
        return preg_match('/^[=+@\-\t\r\n]/', $text) ? "'".$text : $text;
    }
}
