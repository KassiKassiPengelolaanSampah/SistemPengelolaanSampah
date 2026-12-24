<?php

namespace App\Http\Controllers;

use App\Http\Requests\DepositRequest;
use App\Http\Requests\ReportRequest;
use App\Models\Bank;
use App\Models\Customer;
use App\Models\Deposit;
use App\Models\DepositItem;
use App\Models\NonValueDepositItem;
use App\Models\User;
use App\Models\WasteCategory;
use App\Models\WasteType;
use App\Services\RecordDeposit;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DepositController extends Controller
{
    public function index(ReportRequest $request): View
    {
        $data = $request->validated();
        $isManager = $request->user()->role === 'pengelola';
        $deposits = Deposit::query()->accessibleTo($request->user())
            ->with(['bank', $isManager ? 'customer.bank:id,nama_bank_sampah' : 'customer'])
            ->when($data['bank_id'] ?? null, fn ($query, $bankId) => $query->where('bank_sampah_id', $bankId))
            ->when($data['customer_origin'] ?? null, function (Builder $query, string $origin): void {
                $query->whereHas('customer', fn (Builder $customer): Builder => $customer->whereColumn(
                    'nasabah.bank_sampah_id', $origin === 'external' ? '!=' : '=', 'setoran_sampah.bank_sampah_id'
                ));
            })
            ->when($data['month'] ?? null, function ($query, $month): void {
                $start = CarbonImmutable::createFromFormat('!Y-m', $month);
                $query->where('tanggal', '>=', $start)->where('tanggal', '<', $start->addMonth());
            })
            ->latest('tanggal')->latest('id')->paginate(20)->withQueryString();

        return view('deposits.index', [
            'deposits' => $deposits,
            'banks' => Bank::query()->receivingFor($request->user())->orderBy('nomor_induk')->get(),
            'isManager' => $isManager,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Deposit::class);

        $manager = $request->user();
        $banks = Bank::query()->accessibleTo($manager)->orderBy('nomor_induk')->get();
        $selected = null;
        $oldId = filter_var($request->old('customer_id'), FILTER_VALIDATE_INT);
        $token = $request->old('customer_token');
        if ($banks->count() === 1 && $oldId && is_string($token)) {
            $customer = Customer::with('bank')->find($oldId);
            if ($customer && hash_equals($customer->depositSelectionToken($manager), $token)) {
                $selected = $this->customerOption($customer, $manager);
            }
        }

        return view('deposits.form', [
            'banks' => $banks,
            'selected' => $selected,
            'commonNames' => WasteType::COMMON_NAMES,
            'itemNames' => $banks->count() === 1 ? $this->itemNames($banks->first()) : [],
            'customers' => Customer::query()->accessibleTo($manager)->with('bank:id,nama_bank_sampah')
                ->orderBy('nama')->limit(10)->get(['id', 'nama', 'bank_sampah_id'])
                ->map(fn (Customer $customer): array => $this->customerOption($customer, $manager)),
            'categories' => WasteCategory::orderBy('id')->get(),
        ]);
    }

    /** @return array<string, list<string>> */
    private function itemNames(Bank $bank): array
    {
        $deposits = $bank->deposits()->where('status', 'selesai')->select('id');
        $columns = ['category', 'item_name'];
        $names = DepositItem::query()->select($columns)->whereIn('setoran_id', $deposits)
            ->union(NonValueDepositItem::query()->select($columns)->whereIn('setoran_id', $deposits))
            ->toBase()->get();

        $byCategory = [];
        foreach ($names as $item) {
            $byCategory[$item->category][] = $item->item_name;
        }

        return $byCategory;
    }

    public function searchCustomers(Request $request): array
    {
        Gate::authorize('create', Deposit::class);
        $manager = $request->user();
        abort_unless($manager->banks()->count() === 1, 403);
        $name = $request->validate(['name' => ['required', 'string', 'min:2', 'max:255', 'not_regex:/[%_\\\\]/']])['name'];

        return Customer::query()->with('bank:id,nama_bank_sampah')
            ->whereLike('nama', '%'.$name.'%')
            ->orderByRaw('case when nama = ? then 0 else 1 end', [$name])
            ->orderBy('nama')->orderBy('id')->limit(15)
            ->get(['id', 'nama', 'bank_sampah_id'])
            ->map(fn (Customer $customer): array => $this->customerOption($customer, $manager))->all();
    }

    /** @return array{id: int, name: string, bank: string, bankId: int, token: string} */
    private function customerOption(Customer $customer, User $manager): array
    {
        return [
            'id' => $customer->id,
            'name' => $customer->name,
            'bank' => $customer->bank->name,
            'bankId' => $customer->bank_id,
            'token' => $customer->depositSelectionToken($manager),
        ];
    }

    public function lookup(Request $request): array
    {
        Gate::authorize('create', Deposit::class);
        abort_unless($request->user()->banks()->exists(), 403);
        $data = $request->validate(['number' => ['required', 'string', 'max:50'], 'phone' => ['required', 'string', 'max:25']]);
        $customer = Customer::where('no_induk', $data['number'])
            ->where('no_telepon', User::normalizePhone($data['phone']))->firstOrFail();

        return ['id' => $customer->id, 'name' => $customer->name, 'number' => $customer->no_induk];
    }

    public function store(DepositRequest $request, RecordDeposit $recorder): RedirectResponse
    {
        $deposit = $recorder->handle($request->user(), $request->validated());

        return to_route('deposits.show', $deposit)->with('status', 'Setoran berhasil dicatat.');
    }

    public function show(Deposit $deposit): View
    {
        Gate::authorize('view', $deposit);

        return view('deposits.show', ['deposit' => $deposit->load(['bank', 'customer', 'recorder', 'items', 'nonValueItems'])]);
    }
}
