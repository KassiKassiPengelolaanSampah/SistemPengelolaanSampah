<?php

namespace App\Http\Controllers;

use App\Http\Requests\WasteTypeRequest;
use App\Http\Resources\WasteTypeResource;
use App\Models\Bank;
use App\Models\WasteCategory;
use App\Models\WasteType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WasteTypeController extends Controller
{
    public function index(Request $request): View|AnonymousResourceCollection
    {
        Gate::authorize('manage-catalog');

        $types = WasteType::availableTo($request->user())->with('wasteCategory')->orderBy('kategori_id')->orderBy('nama_jenis')->paginate(30);

        return $request->is('api/*') ? WasteTypeResource::collection($types) : view('waste-types.index', compact('types'));
    }

    public function show(WasteType $wasteType): WasteTypeResource
    {
        Gate::authorize('manage-catalog');

        abort_unless(WasteType::availableTo(request()->user())->whereKey($wasteType->id)->exists(), 403);

        return new WasteTypeResource($wasteType);
    }

    public function create(Request $request): View
    {
        Gate::authorize('manage-catalog');

        $type = new WasteType(['is_active' => true]);
        if ($request->query('category') === 'residu') {
            $type->kategori_id = WasteCategory::where('kode', 'residu')->sole()->id;
        }

        return $this->form($type);
    }

    public function store(WasteTypeRequest $request): RedirectResponse|JsonResponse
    {
        $type = WasteType::create($request->validated());
        if ($request->is('api/*')) {
            return (new WasteTypeResource($type->refresh()))->response()->setStatusCode(201);
        }
        if ($request->expectsJson()) {
            return response()->json(['id' => $type->id, 'name' => $type->name, 'category' => $type->wasteCategory->nama_kategori, 'bank_id' => $type->bank_sampah_id, 'active' => $type->is_active], 201);
        }

        return to_route('waste-types.index')->with('status', 'Jenis sampah ditambahkan.');
    }

    public function edit(WasteType $wasteType): View
    {
        Gate::authorize('edit-type', $wasteType);

        return $this->form($wasteType);
    }

    public function update(WasteTypeRequest $request, WasteType $wasteType): RedirectResponse|WasteTypeResource
    {
        $wasteType->update($request->validated());
        $wasteType->unsetRelation('wasteCategory');
        if ($request->is('api/*')) {
            return new WasteTypeResource($wasteType);
        }

        return to_route('waste-types.index')->with('status', 'Jenis sampah diperbarui.');
    }

    private function form(WasteType $type): View
    {
        return view('waste-types.form', ['type' => $type, 'banks' => Bank::query()->accessibleTo(request()->user())->get(), 'categories' => WasteCategory::orderBy('id')->get()]);
    }
}
