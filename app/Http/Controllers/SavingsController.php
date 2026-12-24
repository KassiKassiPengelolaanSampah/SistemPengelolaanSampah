<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Models\Customer;
use App\Models\Deposit;
use App\Models\SavingsEntry;
use App\Models\User;
use App\Services\PassbookPdf;
use App\Services\RecordDeposit;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SavingsController extends Controller
{
    private function ledger(User $user): Builder
    {
        abort_unless($user->isResident() || $user->role === 'pengelola', 403);
        $entries = SavingsEntry::query()->successful();
        if ($user->isResident()) {
            return $entries->where('nasabah_id', $user->customer?->id ?? 0);
        }

        return $entries->whereIn('bank_sampah_id', $user->banks()->select('bank_sampah.id'));
    }

    private function filterLedger(Request $request, Builder $query): array
    {
        $user = $request->user();
        $filters = $request->validate([
            'customer_id' => ['nullable', 'integer'],
            'bank_id' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:320'],
            'rt' => ['nullable', 'digits_between:1,3'],
        ]);
        $banks = $user->isResident()
            ? Bank::query()->whereIn('id', (clone $query)->select('bank_sampah_id'))
            : Bank::query()->accessibleTo($user);
        $banks = $banks->orderBy('nama_bank_sampah')->get()->keyBy('id');
        if (isset($filters['bank_id'])) {
            abort_unless($banks->has((int) $filters['bank_id']), 403);
            $query->where('bank_sampah_id', $filters['bank_id']);
        }

        $customers = Customer::query()->whereIn('id', (clone $query)->select('nasabah_id'))
            ->orderBy('nama')->get(['id', 'nama', 'no_induk', 'rt'])->keyBy('id');
        $rtOptions = $customers->pluck('rt')->filter(fn (?string $rt): bool => ctype_digit($rt ?? ''))
            ->map(fn (string $rt): int => (int) $rt)->unique()->sort()->values();
        $selectedCustomer = null;
        if (isset($filters['customer_id'])) {
            $selectedCustomer = $customers->get((int) $filters['customer_id']);
            abort_unless($selectedCustomer, 403);
            $query->where('nasabah_id', $selectedCustomer->id);
        }
        if (! $user->isResident()) {
            $matches = $customers;
            if (isset($filters['rt'])) {
                $matches = $matches->filter(fn (Customer $customer): bool => is_numeric($customer->rt)
                    && (int) $customer->rt === (int) $filters['rt']);
            }
            if (isset($filters['search'])) {
                $matches = $matches->filter(fn (Customer $customer): bool => Str::contains(
                    $customer->name.' · '.$customer->no_induk, $filters['search'], ignoreCase: true
                ));
                if (! $selectedCustomer && $matches->count() === 1) {
                    $selectedCustomer = $matches->first();
                }
            }
            if (isset($filters['search']) || isset($filters['rt'])) {
                $query->whereIn('nasabah_id', $matches->keys());
            }
        }

        return compact('filters', 'customers', 'banks', 'rtOptions', 'selectedCustomer');
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $query = $this->ledger($user);
        $totalBalance = SavingsEntry::whereIn('id', (clone $query)->latestAccountIds())->sum('saldo');
        $monthStart = CarbonImmutable::now()->startOfMonth();
        $monthlyTotals = $user->isResident() ? null : (clone $query)
            ->where('tanggal', '>=', $monthStart)->where('tanggal', '<', $monthStart->addMonth())
            ->selectRaw('COALESCE(SUM(kredit), 0) AS incoming, COALESCE(SUM(debit), 0) AS outgoing')
            ->first();

        $selection = $this->filterLedger($request, $query);
        $accounts = null;
        if ($user->isResident() || $selection['selectedCustomer']) {
            $latest = (clone $query)->latestAccountIds();
            $accounts = SavingsEntry::whereIn('id', $latest)->latest('id')->paginate(8, ['*'], 'accounts')->withQueryString();
        }

        $entries = $query->with('confirmedBy:id,name')->latest('id')->paginate(20)->withQueryString();
        $deposits = Deposit::query()->accessibleTo($user)->with('items', 'nonValueItems')
            ->whereIn('id', $entries->pluck('setoran_id'))->get()->keyBy('id');

        return view('savings.index', [
            'accounts' => $accounts, 'entries' => $entries, 'deposits' => $deposits, 'totalBalance' => $totalBalance,
            'monthlyTotals' => $monthlyTotals, 'monthLabel' => $monthStart->locale('id')->translatedFormat('F Y'),
            ...$selection,
        ]);
    }

    public function pdf(Request $request, PassbookPdf $pdf): Response
    {
        $query = $this->ledger($request->user());
        $selection = $this->filterLedger($request, $query);
        $entries = $query->oldest('id')->get();
        abort_if($entries->isEmpty(), 404);
        $filename = 'tabungan-'.($selection['selectedCustomer']?->id ?? 'umum');
        if (isset($selection['filters']['bank_id'])) {
            $filename .= '-'.$selection['filters']['bank_id'];
        }

        return response($pdf->render($entries, $selection['customers'], $selection['banks']), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function withdraw(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'pengelola', 403);
        $data = $request->validate([
            'bank_id' => ['required', 'integer'],
            'customer_id' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999999999'],
            'request_key' => ['required', 'uuid'],
        ]);
        DB::transaction(function () use ($request, $data): void {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            $bankId = (int) $data['bank_id'];
            abort_unless($user->role === 'pengelola' && $user->canAccessBank($bankId), 403);
            $customer = Customer::lockForUpdate()->findOrFail($data['customer_id']);
            $amount = RecordDeposit::scaledInteger((string) $data['amount'], 2);
            $existing = SavingsEntry::where('request_key', $data['request_key'])->lockForUpdate()->first();
            if ($existing) {
                abort_unless($existing->nasabah_id === $customer->id && $existing->bank_sampah_id === $bankId
                    && $existing->dikonfirmasi_oleh === $user->id && $existing->debit === RecordDeposit::decimal($amount, 2), 409);

                return;
            }
            $entry = SavingsEntry::query()->forAccount($customer->id, $bankId)
                ->successful()->latest('id')->lockForUpdate()->first();
            $balance = RecordDeposit::scaledInteger($entry?->saldo ?? '0', 2);
            if ($amount > $balance) {
                throw ValidationException::withMessages(['amount' => 'Saldo nasabah di bank ini tidak mencukupi.']);
            }
            SavingsEntry::create([
                'bank_sampah_id' => $bankId, 'nasabah_id' => $customer->id, 'tanggal' => now(),
                'jenis_mutasi' => 'pencairan', 'debit' => RecordDeposit::decimal($amount, 2),
                'saldo' => RecordDeposit::decimal($balance - $amount, 2), 'request_key' => $data['request_key'],
                'dikonfirmasi_oleh' => $user->id, 'dikonfirmasi_pada' => now(),
            ]);
        }, 3);

        return to_route('savings.index', $request->only('customer_id', 'bank_id'))->with('status', 'Pencairan tunai telah dicatat.');
    }
}
