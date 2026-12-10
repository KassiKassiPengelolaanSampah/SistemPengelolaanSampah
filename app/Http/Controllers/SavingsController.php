<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Deposit;
use App\Models\SavingsEntry;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SavingsController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->role === 'pengelola', 403);
        $data = $request->validate(['customer_id' => ['nullable', 'integer']]);
        $customers = Customer::query()->accessibleTo($request->user())->with('bank')->orderBy('nama')->get();
        $customerId = isset($data['customer_id']) ? (int) $data['customer_id'] : null;
        abort_if($customerId && ! $customers->contains('id', $customerId), 403);
        $entries = SavingsEntry::query()->join('nasabah', 'nasabah.id', '=', 'mutasi_tabungan.nasabah_id')
            ->join('bank_sampah', 'bank_sampah.id', '=', 'mutasi_tabungan.bank_sampah_id')
            ->whereIn('mutasi_tabungan.nasabah_id', $customers->modelKeys())
            ->whereIn('mutasi_tabungan.bank_sampah_id', $request->user()->banks()->select('bank_sampah.id'))
            ->when($customerId, fn ($query) => $query->where('mutasi_tabungan.nasabah_id', $customerId))
            ->select('mutasi_tabungan.*', 'nasabah.nama', 'bank_sampah.nama_bank_sampah')
            ->latest('mutasi_tabungan.id')->paginate(20)->withQueryString();
        $deposits = Deposit::query()->accessibleTo($request->user())->with('items', 'nonValueItems')
            ->whereIn('id', $entries->pluck('setoran_id'))->get()->keyBy('id');

        return view('savings.index', compact('entries', 'customers', 'deposits'));
    }
}
