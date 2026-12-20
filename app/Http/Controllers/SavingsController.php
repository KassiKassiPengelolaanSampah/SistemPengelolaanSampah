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

    public function index(Request $request): View
    {
        $user = $request->user();
        $query = $this->ledger($user);
        $data = $request->validate(['customer_id' => ['nullable', 'integer'], 'bank_id' => ['nullable', 'integer']]);
        $customers = Customer::query()->whereIn('id', (clone $query)->select('nasabah_id'))->orderBy('nama')->get();
        $banks = $user->isResident()
            ? Bank::query()->whereIn('id', (clone $query)->select('bank_sampah_id'))
            : Bank::query()->accessibleTo($user);
        $banks = $banks->orderBy('nama_bank_sampah')->get();
        $totalBalance = SavingsEntry::whereIn('id', (clone $query)->latestAccountIds())->sum('saldo');
        $monthStart = CarbonImmutable::now()->startOfMonth();
        $monthlyTotals = $user->isResident() ? null : (clone $query)
            ->where('tanggal', '>=', $monthStart)->where('tanggal', '<', $monthStart->addMonth())
            ->selectRaw('COALESCE(SUM(kredit), 0) AS incoming, COALESCE(SUM(debit), 0) AS outgoing')
            ->first();

        if (isset($data['customer_id'])) {
            abort_unless($customers->contains('id', $data['customer_id']), 403);
            $query->where('nasabah_id', $data['customer_id']);
        }
        if (isset($data['bank_id'])) {
            abort_unless($banks->contains('id', $data['bank_id']), 403);
            $query->where('bank_sampah_id', $data['bank_id']);
        }

        $latest = (clone $query)->latestAccountIds();
        $accounts = SavingsEntry::whereIn('id', $latest)->latest('id')->paginate(8, ['*'], 'accounts')->withQueryString();
        $entries = $query->with('confirmedBy:id,name')->latest('id')->paginate(20)->withQueryString();
        $deposits = Deposit::query()->accessibleTo($user)->with('items', 'nonValueItems')
            ->whereIn('id', $entries->pluck('setoran_id'))->get()->keyBy('id');

        return view('savings.index', [
            'accounts' => $accounts, 'entries' => $entries, 'deposits' => $deposits, 'totalBalance' => $totalBalance,
            'monthlyTotals' => $monthlyTotals, 'monthLabel' => $monthStart->locale('id')->translatedFormat('F Y'),
            'customers' => $customers->keyBy('id'), 'banks' => $banks->keyBy('id'),
        ]);
    }

    public function pdf(Request $request, PassbookPdf $pdf): Response
    {
        $data = $request->validate(['bank_id' => ['required', 'integer'], 'customer_id' => ['required', 'integer']]);
        $entries = $this->ledger($request->user())->forAccount((int) $data['customer_id'], (int) $data['bank_id'])
            ->oldest('id')->get();
        abort_if($entries->isEmpty(), 403);
        $customer = Customer::findOrFail($data['customer_id']);
        $bank = Bank::findOrFail($data['bank_id']);

        return response($pdf->render($customer, $bank, $entries), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="tabungan-'.$customer->id.'-'.$bank->id.'.pdf"',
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
