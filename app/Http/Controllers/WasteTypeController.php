<?php

namespace App\Http\Controllers;

use App\Http\Requests\WasteTypeRequest;
use App\Models\WasteType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WasteTypeController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-master');

        return view('waste-types.index', ['types' => WasteType::orderBy('category')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        Gate::authorize('manage-master');

        return view('waste-types.form', ['type' => new WasteType(['is_active' => true, 'price_per_kg' => 0])]);
    }

    public function store(WasteTypeRequest $request): RedirectResponse
    {
        WasteType::create($request->validated());

        return to_route('waste-types.index')->with('status', 'Jenis sampah ditambahkan.');
    }

    public function edit(WasteType $wasteType): View
    {
        Gate::authorize('manage-master');

        return view('waste-types.form', ['type' => $wasteType]);
    }

    public function update(WasteTypeRequest $request, WasteType $wasteType): RedirectResponse
    {
        $wasteType->update($request->validated());

        return to_route('waste-types.index')->with('status', 'Harga diperbarui. Harga pada setoran terdahulu tetap tersimpan.');
    }
}
