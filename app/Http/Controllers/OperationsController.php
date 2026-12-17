<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Models\WasteCategory;
use App\Models\WasteType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OperationsController extends Controller
{
    public function processing(Request $request): View
    {
        $banks = Bank::query()->accessibleTo($request->user())->orderBy('nomor_induk')->get();
        $types = WasteType::availableTo($request->user())->where('is_active', true)
            ->whereHas('wasteCategory', fn ($query) => $query->where('kode', 'residu'))
            ->orderBy('nama_jenis')->get();
        $records = DB::table('pengolahan_sampah as p')->join('jenis_sampah as j', 'j.id', '=', 'p.jenis_sampah_id')
            ->join('bank_sampah as b', 'b.id', '=', 'p.bank_sampah_id')
            ->where('p.proses', 'tpa')->whereIn('p.bank_sampah_id', $banks->modelKeys())
            ->select('p.tanggal', 'p.berat_kg', 'p.tujuan', 'p.keterangan', 'b.nama_bank_sampah', 'j.nama_jenis')
            ->latest('p.tanggal')->latest('p.id')->paginate(20);

        return view('operations.processing', compact('banks', 'types', 'records'));
    }

    public function storeProcessing(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'pengelola', 403);
        $category = WasteCategory::where('kode', 'residu')->sole();
        $data = $request->validate([
            'bank_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'process' => ['sometimes', 'in:tpa'],
            'type_id' => [
                'required', 'integer',
                Rule::exists('jenis_sampah', 'id')
                    ->where('kategori_id', $category->id)
                    ->where('is_active', true)
                    ->where(fn ($query) => $query->whereNull('bank_sampah_id')
                        ->orWhere('bank_sampah_id', $request->integer('bank_id'))),
            ],
            'weight' => ['required', 'numeric', 'decimal:0,3', 'min:0.001', 'max:100000'],
            'output' => ['prohibited'],
            'destination' => ['required', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'type_id.exists' => 'Pilih jenis residu yang aktif di bank ini.',
            'process.in' => 'Hanya pembuangan residu ke TPA yang dapat dicatat.',
        ]);
        abort_unless($request->user()->canAccessBank((int) $data['bank_id']), 403);
        DB::table('pengolahan_sampah')->insert([
            'bank_sampah_id' => $data['bank_id'], 'jenis_sampah_id' => $data['type_id'],
            'recorded_by' => $request->user()->id, 'tanggal' => $data['date'], 'proses' => 'tpa',
            'berat_kg' => $data['weight'],
            'tujuan' => $data['destination'], 'keterangan' => $data['notes'] ?? null,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return to_route('processing.index')->with('status', 'Pembuangan residu ke TPA berhasil dicatat.');
    }
}
