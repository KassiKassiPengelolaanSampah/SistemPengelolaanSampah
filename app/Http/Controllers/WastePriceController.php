<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Models\WastePrice;
use App\Models\WasteType;
use App\Services\EffectiveWastePrice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WastePriceController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('manage-catalog');
        $banks = Bank::query()->accessibleTo($request->user())->orderBy('nomor_induk')->get();
        $types = WasteType::availableTo($request->user())->with('wasteCategory')->where('is_active', true)->where('bernilai_jual', true)->orderBy('nama_jenis')->get();
        $prices = WastePrice::query()->whereIn('harga_sampah.bank_sampah_id', $banks->modelKeys())
            ->join('jenis_sampah', 'jenis_sampah.id', '=', 'harga_sampah.jenis_sampah_id')
            ->join('bank_sampah', 'bank_sampah.id', '=', 'harga_sampah.bank_sampah_id')
            ->select('harga_sampah.*', 'nama_bank_sampah', 'nama_jenis')->latest('berlaku_mulai')->latest('harga_sampah.id')->paginate(30);

        return view('waste-types.prices', compact('banks', 'types', 'prices'));
    }

    public function store(Request $request, EffectiveWastePrice $prices): RedirectResponse|JsonResponse
    {
        Gate::authorize('manage-catalog');
        $data = $request->validate([
            'bank_id' => ['required', 'integer', 'exists:bank_sampah,id'],
            'jenis_sampah_id' => ['required', 'integer', 'exists:jenis_sampah,id'],
            'berlaku_mulai' => ['required', 'date_format:Y-m-d'],
            'harga_per_kg' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:10000000'],
        ]);
        $bank = Bank::findOrFail($data['bank_id']);
        Gate::authorize('view', $bank);
        $price = $prices->add($bank, WasteType::findOrFail($data['jenis_sampah_id']), $data['berlaku_mulai'], (string) $data['harga_per_kg']);

        if ($request->is('api/*')) {
            return response()->json(['data' => $price->only(['id', 'bank_sampah_id', 'jenis_sampah_id', 'harga_per_kg', 'berlaku_mulai', 'berlaku_sampai'])], 201);
        }

        return to_route('prices.index')->with('status', 'Periode harga berhasil disimpan.');
    }

    public function lookup(Request $request, EffectiveWastePrice $prices): JsonResponse
    {
        $data = $request->validate([
            'bank_id' => ['required', 'integer', 'exists:bank_sampah,id'],
            'date' => ['required', 'date_format:Y-m-d'],
        ]);
        abort_unless($request->user()->canAccessBank((int) $data['bank_id']), 403);

        return response()->json($prices->onDate((int) $data['bank_id'], $data['date'])->pluck('harga_per_kg', 'jenis_sampah_id'));
    }
}
