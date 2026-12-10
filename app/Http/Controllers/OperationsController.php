<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Models\WasteSale;
use App\Models\WasteTransport;
use App\Models\WasteType;
use App\Services\RecordDeposit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OperationsController extends Controller
{
    public function sales(Request $request): View
    {
        return $this->index($request, true);
    }

    public function transports(Request $request): View
    {
        return $this->index($request, false);
    }

    public function storeSale(Request $request): RedirectResponse
    {
        return $this->store($request, true);
    }

    public function storeTransport(Request $request): RedirectResponse
    {
        return $this->store($request, false);
    }

    private function index(Request $request, bool $sale): View
    {
        $banks = Bank::query()->accessibleTo($request->user())->orderBy('nomor_induk')->get();
        $table = $sale ? 'penjualan_sampah' : 'pengangkutan_sampah';
        $records = DB::table($table)->whereIn("$table.bank_sampah_id", $banks->modelKeys())
            ->join('bank_sampah', 'bank_sampah.id', '=', "$table.bank_sampah_id")
            ->select("$table.*", 'nama_bank_sampah')->latest($sale ? 'tanggal' : 'tanggal_angkut')->latest("$table.id")->paginate(20);
        $parent = $sale ? 'penjualan_id' : 'pengangkutan_id';
        $details = DB::table('detail_'.$table)->whereIn($parent, $records->pluck('id'))
            ->join('jenis_sampah', 'jenis_sampah.id', '=', 'jenis_sampah_id')
            ->get()->groupBy($parent);
        $types = WasteType::with('wasteCategory')->where('is_active', true)
            ->when($sale, fn ($query) => $query->where('bernilai_jual', true))->orderBy('nama_jenis')->get();

        return view('operations.index', compact('sale', 'banks', 'types', 'records', 'details'));
    }

    private function store(Request $request, bool $sale): RedirectResponse
    {
        abort_unless($request->user()->role === 'pengelola', 403);
        $typeRule = Rule::exists('jenis_sampah', 'id')->where('is_active', true);
        if ($sale) {
            $typeRule->where('bernilai_jual', true);
        }
        $rules = [
            'bank_id' => ['required', 'integer', 'exists:bank_sampah,id'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'destination' => ['required', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*' => [$sale ? 'array:waste_type_id,weight_kg,price_per_kg' : 'array:waste_type_id,weight_kg'],
            'items.*.waste_type_id' => ['required', 'integer', $typeRule],
            'items.*.weight_kg' => ['required', 'numeric', 'decimal:0,3', 'min:0.001', 'max:100000'],
        ];
        if ($sale) {
            $rules['items.*.price_per_kg'] = ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:10000000'];
        }
        $data = $request->validate($rules);
        abort_unless($request->user()->canAccessBank((int) $data['bank_id']), 403);
        DB::transaction(function () use ($data, $sale): void {
            $grams = 0;
            $cents = 0;
            $details = [];
            foreach ($data['items'] as $item) {
                $weight = RecordDeposit::scaledInteger((string) $item['weight_kg'], 3);
                $detail = ['jenis_sampah_id' => $item['waste_type_id'], 'berat_kg' => RecordDeposit::decimal($weight, 3)];
                $grams += $weight;
                if ($sale) {
                    $price = (string) $item['price_per_kg'];
                    $subtotal = RecordDeposit::subtotal($weight, $price);
                    $cents += $subtotal;
                    $detail += ['harga_per_kg' => $price, 'subtotal' => RecordDeposit::decimal($subtotal, 2)];
                }
                $details[] = $detail;
            }
            $common = ['bank_sampah_id' => $data['bank_id'], 'keterangan' => $data['notes'] ?? null];
            if ($sale) {
                $record = WasteSale::create($common + [
                    'tanggal' => $data['date'], 'nama_pembeli' => $data['destination'],
                    'total_berat' => RecordDeposit::decimal($grams, 3), 'total_harga' => RecordDeposit::decimal($cents, 2),
                ]);
                $table = 'detail_penjualan_sampah';
                $key = 'penjualan_id';
            } else {
                $record = WasteTransport::create($common + ['tanggal_angkut' => $data['date'], 'tujuan' => $data['destination']]);
                $table = 'detail_pengangkutan_sampah';
                $key = 'pengangkutan_id';
            }
            DB::table($table)->insert(array_map(fn (array $detail): array => $detail + [$key => $record->id], $details));
        });

        return to_route($sale ? 'sales.index' : 'transports.index')->with('status', 'Catatan berhasil disimpan.');
    }
}
