<?php

namespace App\Http\Controllers;

use App\Http\Requests\DepositRequest;
use App\Http\Requests\ReportRequest;
use App\Models\Bank;
use App\Models\Customer;
use App\Models\Deposit;
use App\Models\WasteType;
use App\Services\RecordDeposit;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DepositController extends Controller
{
    public function index(ReportRequest $request): View
    {
        $data = $request->validated();
        $deposits = Deposit::query()->accessibleTo($request->user())->with(['bank', 'customer'])
            ->when($data['bank_id'] ?? null, fn ($query, $bankId) => $query->where('bank_id', $bankId))
            ->when($data['month'] ?? null, function ($query, $month): void {
                $start = CarbonImmutable::createFromFormat('!Y-m', $month);
                $query->whereBetween('deposited_at', [$start->toDateString(), $start->endOfMonth()->toDateString()]);
            })
            ->latest('deposited_at')->latest('id')->paginate(20)->withQueryString();

        return view('deposits.index', ['deposits' => $deposits, 'banks' => Bank::query()->accessibleTo($request->user())->orderBy('code')->get()]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Deposit::class);

        return view('deposits.form', [
            'banks' => Bank::query()->accessibleTo($request->user())->orderBy('code')->get(),
            'customers' => Customer::query()->accessibleTo($request->user())->orderBy('name')->get(),
            'types' => WasteType::query()->where('is_active', true)->orderBy('category')->orderBy('name')->get(),
        ]);
    }

    public function store(DepositRequest $request, RecordDeposit $recorder): RedirectResponse
    {
        $deposit = $recorder->handle($request->user(), $request->validated());

        return to_route('deposits.show', $deposit)->with('status', 'Setoran berhasil dicatat.');
    }

    public function show(Deposit $deposit): View
    {
        Gate::authorize('view', $deposit);

        return view('deposits.show', ['deposit' => $deposit->load(['bank', 'customer', 'recorder', 'items'])]);
    }
}
