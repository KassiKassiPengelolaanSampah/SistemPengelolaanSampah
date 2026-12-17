<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Models\WasteCategory;
use App\Models\WasteSale;
use App\Models\WasteType;
use App\Services\RecordDeposit;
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
        $types = WasteType::availableTo($request->user())->with('wasteCategory')->where('is_active', true)
            ->whereHas('wasteCategory', fn ($query) => $query->whereIn('kode', ['organik', 'residu']))->orderBy('nama_jenis')->get();
        $records = DB::table('pengolahan_sampah as p')->join('jenis_sampah as j', 'j.id', '=', 'p.jenis_sampah_id')
            ->join('bank_sampah as b', 'b.id', '=', 'p.bank_sampah_id')
            ->whereIn('p.bank_sampah_id', $banks->modelKeys())->select('p.*', 'b.nama_bank_sampah', 'j.nama_jenis')
            ->latest('p.tanggal')->latest('p.id')->paginate(20);

        return view('operations.processing', compact('banks', 'types', 'records'));
    }

    public function storeProcessing(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'pengelola', 403);
        $compost = $request->input('process') === 'kompos';
        $category = WasteCategory::where('kode', $compost ? 'organik' : 'residu')->sole();
        $data = $request->validate([
            'bank_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'process' => ['required', Rule::in(['kompos', 'tpa'])],
            'type_id' => ['required', 'integer', Rule::exists('jenis_sampah', 'id')->where(fn ($query) => $query->whereNull('bank_sampah_id')->orWhere('bank_sampah_id', $request->integer('bank_id')))->where('kategori_id', $category->id)->where('is_active', true)],
            'weight' => ['required', 'numeric', 'decimal:0,3', 'min:0.001', 'max:100000'],
            'output' => [$compost ? 'required' : 'prohibited', 'nullable', 'numeric', 'decimal:0,3', 'min:0.001', 'max:100000'],
            'destination' => ['required', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        abort_unless($request->user()->canAccessBank((int) $data['bank_id']), 403);
        DB::table('pengolahan_sampah')->insert([
            'bank_sampah_id' => $data['bank_id'], 'jenis_sampah_id' => $data['type_id'],
            'recorded_by' => $request->user()->id, 'tanggal' => $data['date'], 'proses' => $data['process'],
            'berat_kg' => $data['weight'], 'hasil_kompos_kg' => $data['output'] ?? null,
            'tujuan' => $data['destination'], 'keterangan' => $data['notes'] ?? null,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return to_route('processing.index')->with('status', 'Pengolahan sampah berhasil dicatat.');
    }

    public function sales(Request $request): View
    {
        $banks = Bank::query()->accessibleTo($request->user())->orderBy('nomor_induk')->get();
        $records = DB::table('penjualan_sampah as p')->whereIn('p.bank_sampah_id', $banks->modelKeys())
            ->join('bank_sampah', 'bank_sampah.id', '=', 'p.bank_sampah_id')
            ->select('p.*', 'nama_bank_sampah')->latest('tanggal')->latest('p.id')->paginate(20);
        $details = DB::table('detail_penjualan_sampah')->whereIn('penjualan_id', $records->pluck('id'))
            ->join('jenis_sampah', 'jenis_sampah.id', '=', 'jenis_sampah_id')->get()->groupBy('penjualan_id');
        $types = WasteType::availableTo($request->user())->where('is_active', true)->where('bernilai_jual', true)->orderBy('nama_jenis')->get();

        return view('operations.index', compact('banks', 'types', 'records', 'details'));
    }

    public function storeSale(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'pengelola', 403);
        $typeRule = Rule::exists('jenis_sampah', 'id')->where(fn ($query) => $query->whereNull('bank_sampah_id')->orWhere('bank_sampah_id', $request->integer('bank_id')))->where('is_active', true)->where('bernilai_jual', true);
        $rules = [
            'bank_id' => ['required', 'integer', 'exists:bank_sampah,id'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'destination' => ['required', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*' => ['array:waste_type_id,weight_kg,price_per_kg'],
            'items.*.waste_type_id' => ['required', 'integer', $typeRule],
            'items.*.weight_kg' => ['required', 'numeric', 'decimal:0,3', 'min:0.001', 'max:100000'],
        ];
        $rules['items.*.price_per_kg'] = ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:10000000'];
        $data = $request->validate($rules);
        abort_unless($request->user()->canAccessBank((int) $data['bank_id']), 403);
        DB::transaction(function () use ($data): void {
            $grams = 0;
            $cents = 0;
            $details = [];
            foreach ($data['items'] as $item) {
                $weight = RecordDeposit::scaledInteger((string) $item['weight_kg'], 3);
                $detail = ['jenis_sampah_id' => $item['waste_type_id'], 'berat_kg' => RecordDeposit::decimal($weight, 3)];
                $grams += $weight;

                $price = (string) $item['price_per_kg'];
                $subtotal = RecordDeposit::subtotal($weight, $price);
                $cents += $subtotal;
                $detail += ['harga_per_kg' => $price, 'subtotal' => RecordDeposit::decimal($subtotal, 2)];
                $details[] = $detail;
            }
            $common = ['bank_sampah_id' => $data['bank_id'], 'keterangan' => $data['notes'] ?? null];

            $record = WasteSale::create($common + [
                'tanggal' => $data['date'], 'nama_pembeli' => $data['destination'],
                'total_berat' => RecordDeposit::decimal($grams, 3), 'total_harga' => RecordDeposit::decimal($cents, 2),
            ]);
            DB::table('detail_penjualan_sampah')->insert(array_map(fn (array $detail): array => $detail + ['penjualan_id' => $record->id], $details));
        });

        return to_route('sales.index')->with('status', 'Catatan berhasil disimpan.');
    }
}
