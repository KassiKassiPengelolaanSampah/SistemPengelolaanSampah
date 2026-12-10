<?php

namespace App\Http\Controllers;

use App\Http\Requests\ManagerRequest;
use App\Models\Bank;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ManagerController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-master');

        return view('managers.index', ['managers' => User::query()->where('role', 'pengelola')->with('banks')->orderBy('name')->paginate(15)]);
    }

    public function create(): View
    {
        Gate::authorize('manage-master');

        return view('managers.form', ['manager' => new User, 'banks' => Bank::orderBy('nomor_induk')->get()]);
    }

    public function store(ManagerRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $manager = new User($request->safe()->only(['name', 'email', 'password']));
            $manager->role = 'pengelola';
            $manager->bank_sampah_id = $request->validated('bank_ids')[0];
            $manager->save();
            $manager->banks()->sync($request->validated('bank_ids'));
        });

        return to_route('managers.index')->with('status', 'Pengelola dan penugasannya ditambahkan.');
    }

    public function edit(User $manager): View
    {
        Gate::authorize('manage-master');
        abort_unless($manager->role === 'pengelola', 404);

        return view('managers.form', ['manager' => $manager, 'banks' => Bank::orderBy('nomor_induk')->get()]);
    }

    public function update(ManagerRequest $request, User $manager): RedirectResponse
    {
        abort_unless($manager->role === 'pengelola', 404);
        DB::transaction(function () use ($request, $manager): void {
            $manager->fill($request->safe()->only(['name', 'email']));
            if ($request->filled('password')) {
                $manager->password = $request->validated('password');
            }
            $manager->bank_sampah_id = $request->validated('bank_ids')[0];
            $manager->save();
            $manager->banks()->sync($request->validated('bank_ids'));
        });

        return to_route('managers.index')->with('status', 'Data dan penugasan pengelola diperbarui.');
    }
}
