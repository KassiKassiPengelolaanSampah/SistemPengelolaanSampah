<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerRequest;
use App\Models\Bank;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $customers = Customer::query()->accessibleTo($request->user())->with('bank')
            ->when($data['search'] ?? null, fn ($query, $search) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('customers.index', compact('customers'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Customer::class);

        return view('customers.form', ['customer' => new Customer, 'banks' => Bank::query()->accessibleTo($request->user())->orderBy('code')->get()]);
    }

    public function store(CustomerRequest $request): RedirectResponse
    {
        Customer::create($request->validated());

        return to_route('customers.index')->with('status', 'Nasabah berhasil didaftarkan.');
    }

    public function edit(Customer $customer): View
    {
        Gate::authorize('update', $customer);

        return view('customers.form', ['customer' => $customer, 'banks' => collect([$customer->bank])]);
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        Gate::authorize('update', $customer);
        $customer->update($request->validated());

        return to_route('customers.index')->with('status', 'Data nasabah diperbarui.');
    }
}
