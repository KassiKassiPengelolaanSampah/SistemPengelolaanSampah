<?php

namespace App\Http\Controllers;

use App\Http\Requests\BankDetailRequest;
use App\Http\Requests\BankRequest;
use App\Models\Bank;
use App\Models\Customer;
use App\Models\Deposit;
use App\Services\BankDetail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BankController extends Controller
{
    public function locations(): View
    {
        $banks = Bank::orderBy('nomor_induk')->get(['id', 'nama_bank_sampah', 'alamat', 'rw', 'photo_path'])
            ->sortBy(fn (Bank $bank): string => $bank->rw ?: '—', SORT_NATURAL)->values();
        $locationPhotos = $banks->filter(fn (Bank $bank): bool => $this->hasBankPhoto($bank))
            ->mapWithKeys(fn (Bank $bank): array => [$bank->id => route('locations.photo', $bank)]);

        return view('welcome', [
            'bankSampah' => $banks,
            'locationPhotos' => $locationPhotos,
            'totalWasteKg' => Deposit::where('status', 'selesai')->sum('total_berat'),
            'householdCount' => Customer::whereNotNull('no_kk')->where('no_kk', '<>', '')->distinct()->count('no_kk'),
        ]);
    }

    public function locationPhoto(Bank $bank): StreamedResponse
    {
        return $this->bankPhotoResponse($bank);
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

    private function updateAccount(BankRequest $request): void
    {
        $account = $request->user()->fresh();
        $account->email = $request->validated('email', $account->email);
        if ($account->isDirty('email')) {
            $account->email_verified_at = null;
        }
        if ($request->filled('password')) {
            $account->password = $request->validated('password');
            $account->setRememberToken(null);
        }
        $account->save();
    }

    public function create(): View
    {
        Gate::authorize('create', Bank::class);

        return view('banks.form', ['bank' => new Bank, 'nextCode' => Bank::nextCode()]);
    }

    public function store(BankRequest $request): RedirectResponse
    {
        $this->saveBank($request);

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
        $this->saveBank($request, $bank);
        if ($request->changingAccount()) {
            $request->session()->regenerate();
        }

        return to_route('banks.index')->with('status', 'Perubahan berhasil disimpan.');
    }

    public function photo(Bank $bank): StreamedResponse
    {
        Gate::authorize('view', $bank);

        return $this->bankPhotoResponse($bank);
    }

    private function hasBankPhoto(Bank $bank): bool
    {
        return $bank->photo_path
            && dirname($bank->photo_path) === 'bank-photos'
            && Storage::disk('local')->exists($bank->photo_path);
    }

    private function bankPhotoResponse(Bank $bank): StreamedResponse
    {
        abort_unless($this->hasBankPhoto($bank), 404);

        return Storage::disk('local')->response($bank->photo_path, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function saveBank(BankRequest $request, ?Bank $bank = null): void
    {
        $photoPath = $request->file('photo')?->store('bank-photos', 'local');
        if ($photoPath === false) {
            throw ValidationException::withMessages(['photo' => 'Foto gagal disimpan. Coba unggah lagi.']);
        }

        try {
            $previousPhoto = DB::transaction(function () use ($request, $bank, $photoPath): ?string {
                $record = $bank ? Bank::query()->lockForUpdate()->findOrFail($bank->id) : new Bank;
                $record->fill($request->safe()->only(['name', 'address', 'rw', 'no_telepon']));
                if (! $record->exists) {
                    $record->code = Bank::nextCode(lockForUpdate: true);
                }
                $previousPhoto = $record->photo_path;
                if ($photoPath !== null || $request->boolean('remove_photo')) {
                    $record->photo_path = $photoPath;
                }
                $record->save();
                if ($request->changingAccount()) {
                    $this->updateAccount($request);
                }

                return $previousPhoto !== $record->photo_path ? $previousPhoto : null;
            }, attempts: 3);
        } catch (Throwable $exception) {
            if ($photoPath !== null) {
                Storage::disk('local')->delete($photoPath);
            }

            throw $exception;
        }

        if ($previousPhoto !== null) {
            Storage::disk('local')->delete($previousPhoto);
        }
    }
}
