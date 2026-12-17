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
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View|AnonymousResourceCollection
    {
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $customers = Customer::query()->accessibleTo($request->user())->with('bank')
            ->when($data['search'] ?? null, fn ($query, $search) => $query->where('nama', 'like', '%'.$search.'%'))
            ->orderBy('nama')->paginate(20)->withQueryString();

        return $request->is('api/*') ? CustomerResource::collection($customers) : view('customers.index', compact('customers'));
    }

    public function show(Customer $customer): CustomerResource
    {
        Gate::authorize('view', $customer);

        return new CustomerResource($customer);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Customer::class);

        return view('customers.form', ['customer' => new Customer, 'banks' => Bank::query()->accessibleTo($request->user())->orderBy('nomor_induk')->get()]);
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

        return view('customers.form', ['customer' => $customer, 'banks' => collect([$customer->bank])]);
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

    private function saveAccount(CustomerRequest $request, Customer $customer): Customer
    {
        return DB::transaction(function () use ($request, $customer): Customer {
            $data = $request->safe()->except('password');
            if ($customer->exists) {
                $customer = Customer::query()->lockForUpdate()->findOrFail($customer->id);
                Gate::authorize('update', $customer);
            }
            $data['no_induk'] ??= $customer->no_induk ?? 'NSB-'.Str::upper(Str::random(12));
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
