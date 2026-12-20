<?php

namespace App\Http\Controllers;

use App\Http\Requests\BankDetailRequest;
use App\Http\Requests\BankRequest;
use App\Models\Bank;
use App\Services\BankDetail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BankController extends Controller
{
    public function locations(): View
    {
        return view('welcome', [
            'bankSampah' => Bank::orderBy('nomor_induk')->get(['nama_bank_sampah', 'alamat', 'rw']),
        ]);
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $banks = Bank::query()->accessibleTo($user)->with('managers')->withCount('customers')
            ->orderBy('nomor_induk')->get();

        return view($user->role === 'pengelola' ? 'banks.profile' : 'banks.index', compact('banks'));
    }

    public function show(BankDetailRequest $request, Bank $bank, BankDetail $detail): View
    {
        $tab = $request->validated('tab', 'summary');
        $period = $request->period();
        $bank->load('managers')->loadCount('customers');

        return view('banks.show', [
            'bank' => $bank, 'tab' => $tab, 'tabs' => BankDetailRequest::TABS,
            ...$period,
            ...$detail->data($bank, $request->user(), $tab, $period['start'], $period['end']),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Bank::class);

        return view('banks.form', ['bank' => new Bank]);
    }

    public function store(BankRequest $request): RedirectResponse
    {
        Bank::create($request->validated());

        return to_route('banks.index')->with('status', 'Bank sampah berhasil ditambahkan.');
    }

    public function edit(Bank $bank): View
    {
        Gate::authorize('update', $bank);

        return view('banks.form', compact('bank'));
    }

    public function update(BankRequest $request, Bank $bank): RedirectResponse
    {
        Gate::authorize('update', $bank);
        $bank->update($request->validated());

        return to_route('banks.index')->with('status', 'Data bank sampah diperbarui.');
    }
}
