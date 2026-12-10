<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Bank;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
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
        $data = $request->validated();
        $data['no_induk'] ??= 'NSB-'.Str::upper(Str::random(12));
        $data['jumlah_anggota_kk'] ??= 1;
        $customer = Customer::create($data)->refresh();
        if ($request->is('api/*')) {
            return new CustomerResource($customer);
        }

        return to_route('customers.index')->with('status', 'Nasabah berhasil didaftarkan.');
    }

    public function edit(Customer $customer): View
    {
        Gate::authorize('update', $customer);

        return view('customers.form', ['customer' => $customer, 'banks' => collect([$customer->bank])]);
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse|CustomerResource
    {
        Gate::authorize('update', $customer);
        $data = $request->validated();
        $data['no_induk'] ??= $customer->no_induk;
        $data['jumlah_anggota_kk'] ??= $customer->jumlah_anggota_kk;
        $customer->update($data);
        if ($request->is('api/*')) {
            return new CustomerResource($customer);
        }

        return to_route('customers.index')->with('status', 'Data nasabah diperbarui.');
    }
}
