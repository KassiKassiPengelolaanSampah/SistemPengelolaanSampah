<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Bank;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View|AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'rw' => ['nullable', 'digits_between:1,3'],
            'rt' => ['nullable', 'digits_between:1,3'],
            'bank_id' => ['nullable', 'integer'],
        ]);
        $user = $request->user();
        $bankId = $filters['bank_id'] ?? null;
        abort_if($bankId !== null && ! $user->canAccessBank((int) $bankId), 403);

        $accessibleCustomers = Customer::query()->accessibleTo($user);
        $query = (clone $accessibleCustomers)->with(['bank', 'account:id,role,login_disabled_at'])
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where('nama', 'like', '%'.$search.'%'))
            ->when($bankId !== null, fn ($query) => $query->where('bank_sampah_id', $bankId));
        $areaFields = ['rw' => 'RW', 'rt' => 'RT'];
        foreach (array_keys($areaFields) as $field) {
            if (isset($filters[$field])) {
                $number = (string) (int) $filters[$field];
                $query->whereIn($field, array_unique([$number, str_pad($number, 2, '0', STR_PAD_LEFT), str_pad($number, 3, '0', STR_PAD_LEFT)]));
            }
        }

        $customers = $query->orderBy('nama')->orderBy('id')->paginate(20)->withQueryString();
        if ($request->is('api/*')) {
            return CustomerResource::collection($customers);
        }

        $areaOptions = [];
        foreach (array_keys($areaFields) as $field) {
            $areaOptions[$field] = (clone $accessibleCustomers)->whereNotNull($field)->distinct()->pluck($field)
                ->filter(fn (string $value): bool => ctype_digit($value))
                ->map(fn (string $value): int => (int) $value)->unique()->sort()->values();
        }
        $banks = Bank::query()->accessibleTo($user)->orderBy('nama_bank_sampah')->get();

        return view('customers.index', compact('customers', 'banks', 'areaFields', 'areaOptions', 'filters'));
    }

    public function show(Customer $customer): CustomerResource
    {
        Gate::authorize('view', $customer);

        return new CustomerResource($customer);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Customer::class);
        $banks = Bank::query()->accessibleTo($request->user())->limit(2)->get();

        return view('customers.form', ['customer' => new Customer, 'bank' => $banks->count() === 1 ? $banks->first() : null]);
    }

    public function store(CustomerRequest $request): RedirectResponse|CustomerResource
    {
        $customer = $this->saveAccount($request, new Customer);
        if ($request->is('api/*')) {
            return new CustomerResource($customer);
        }

        return to_route('customers.index')->with('status', 'Akun aktif. Nomor induk nasabah: '.$customer->no_induk.'. Gunakan nomor HP dan kata sandi untuk masuk.');
    }

    public function edit(Customer $customer): View
    {
        Gate::authorize('update', $customer);

        return view('customers.form', ['customer' => $customer, 'bank' => $customer->bank]);
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse|CustomerResource
    {
        Gate::authorize('update', $customer);
        $customer = $this->saveAccount($request, $customer);
        if ($request->is('api/*')) {
            return new CustomerResource($customer);
        }

        return to_route('customers.index')->with('status', 'Data nasabah diperbarui.');
    }

    public function access(Request $request, Customer $customer): RedirectResponse
    {
        Gate::authorize('update', $customer);
        $active = $request->validate(['active' => ['required', 'boolean']])['active'];
        DB::transaction(function () use ($customer, $active) {
            $target = Customer::lockForUpdate()->findOrFail($customer->id);
            Gate::authorize('update', $target);
            $account = $target->account()->where('role', 'masyarakat')->lockForUpdate()->firstOrFail();
            if (($account->login_disabled_at === null) !== (bool) $active) {
                $account->login_disabled_at = $active ? null : now();
                $account->save();
                if (! $active && config('session.driver') === 'database') {
                    DB::connection(config('session.connection'))->table(config('session.table'))
                        ->where('user_id', $account->id)->delete();
                }
            }
        });

        return back()->with('status', $active ? 'Akun nasabah diaktifkan kembali.' : 'Akun nasabah dinonaktifkan.');
    }

    private function saveAccount(CustomerRequest $request, Customer $customer): Customer
    {
        return DB::transaction(function () use ($request, $customer): Customer {
            $data = $request->safe()->except('password');
            if ($customer->exists) {
                $customer = Customer::query()->lockForUpdate()->findOrFail($customer->id);
                Gate::authorize('update', $customer);
            } else {
                $bank = Bank::query()->accessibleTo($request->user())->lockForUpdate()->find($data['bank_id']);
                abort_unless($bank, 403);
                $data['rw'] = $bank->registrationRw();
                if ($data['rw'] === null) {
                    throw ValidationException::withMessages([
                        'rw' => 'Isi RW dengan 1 sampai 3 angka di profil bank sampah sebelum mendaftarkan nasabah.',
                    ]);
                }
                $data['no_induk'] ??= $bank->nextCustomerNumber();
            }
            $data['no_induk'] ??= $customer->no_induk;
            $customer->fill($data);
            if ($customer->user_id) {
                $account = User::where('role', 'masyarakat')->findOrFail($customer->user_id);
            } else {
                $account = new User;
                $account->role = 'masyarakat';
                $account->email = Str::uuid().'@warga.invalid';
                $account->bank_sampah_id = $customer->bank_id;
            }
            $account->name = $customer->name;
            $account->no_hp = $customer->phone;
            if ($request->filled('password')) {
                $account->password = $request->validated('password');
            }
            $account->save();
            $customer->user_id = $account->id;
            $customer->save();

            return $customer->refresh();
        }, 3);
    }
}
