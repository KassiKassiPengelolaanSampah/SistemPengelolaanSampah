<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Services\ResidueReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OperationsController extends Controller
{
    public function processing(Request $request, ResidueReport $report): View
    {
        $banks = Bank::query()->accessibleTo($request->user())->orderBy('nomor_induk')->get();
        $records = $report->query($banks->modelKeys())->paginate(20);

        return view('operations.processing', compact('banks', 'records'));
    }

    public function storeProcessing(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'pengelola', 403);
        $data = $request->validate([
            'bank_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'process' => ['sometimes', 'in:tpa'],
            'type_id' => ['prohibited'],
            'weight' => ['required', 'numeric', 'decimal:0,3', 'min:0.001', 'max:100000'],
            'output' => ['prohibited'],
            'destination' => ['required', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'type_id.prohibited' => 'Catatan pembuangan ke TPA selalu menggunakan jenis Residu.',
            'process.in' => 'Hanya pembuangan residu ke TPA yang dapat dicatat.',
        ]);
        abort_unless($request->user()->canAccessBank((int) $data['bank_id']), 403);
        DB::table('pengolahan_sampah')->insert([
            'bank_sampah_id' => $data['bank_id'], 'jenis_sampah_id' => null,
            'recorded_by' => $request->user()->id, 'tanggal' => $data['date'], 'proses' => 'tpa',
            'berat_kg' => $data['weight'],
            'tujuan' => $data['destination'], 'keterangan' => $data['notes'] ?? null,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return to_route('processing.index')->with('status', 'Pembuangan residu ke TPA berhasil dicatat.');
    }
}
