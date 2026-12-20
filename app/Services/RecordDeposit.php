<?php

namespace App\Services;

use App\Models\Bank;
use App\Models\Customer;
use App\Models\Deposit;
use App\Models\SavingsEntry;
use App\Models\User;
use App\Models\WasteCategory;
use App\Models\WasteType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RecordDeposit
{
    public function __construct(private EffectiveWastePrice $prices) {}

    public function handle(User $user, array $data): Deposit
    {
        return DB::transaction(function () use ($user, $data): Deposit {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            Gate::forUser($user)->authorize('create', Deposit::class);
            $bank = Bank::query()->lockForUpdate()->findOrFail($data['bank_id']);
            Gate::forUser($user)->authorize('view', $bank);
            $requestKey = $data['request_key'] ?? null;
            $hash = hash('sha256', json_encode([
                $bank->id, (int) $data['customer_id'], $data['deposited_at'],
                $data['notes'] ?? null, $data['metode_pembayaran'] ?? null,
                array_values(array_map(fn (array $item): array => [
                    isset($item['waste_type_id']) ? (int) $item['waste_type_id'] : [
                        (int) $item['category_id'], $item['item_name'], self::scaledInteger((string) $item['price_per_kg'], 2),
                    ],
                    self::scaledInteger((string) $item['weight_kg'], 3),
                ], $data['items'])),
            ], JSON_THROW_ON_ERROR));
            if ($requestKey !== null) {
                $existing = Deposit::query()->where('recorded_by', $user->id)->where('request_key', $requestKey)->first();
                if ($existing) {
                    if ($existing->request_hash !== $hash) {
                        throw ValidationException::withMessages(['request_key' => 'Kode kiriman sudah digunakan. Buka formulir setoran baru.']);
                    }

                    return $existing;
                }
            }

            $customer = Customer::query()->lockForUpdate()->find($data['customer_id']);
            if (! $customer || ! $this->validCustomerSelection($customer, $bank, $user, $data)) {
                throw ValidationException::withMessages(['customer_id' => 'Pilih kembali nasabah dari hasil pencarian.']);
            }

            $categories = WasteCategory::whereIn('id', array_column($data['items'], 'category_id'))->pluck('kode', 'id');
            $typeIds = array_column($data['items'], 'waste_type_id');
            if ($typeIds) {
                $types = WasteType::with('wasteCategory')->whereIn('id', $typeIds)
                    ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $prices = $this->prices->onDate($bank->id, $data['deposited_at'])
                    ->whereIn('jenis_sampah_id', $typeIds)->get()->keyBy('jenis_sampah_id');
            }
            $valued = [];
            $nonValue = [];
            $totalGrams = 0;
            $totalCents = 0;
            foreach ($data['items'] as $index => $item) {
                $grams = self::scaledInteger((string) $item['weight_kg'], 3);
                $totalGrams += $grams;
                $detail = ['weight_kg' => self::decimal($grams, 3)];
                if (isset($item['category_id'])) {
                    $category = $categories->get($item['category_id']);
                    if (! $category) {
                        throw ValidationException::withMessages(["items.$index.category_id" => 'Kategori tidak tersedia.']);
                    }
                    $detail += ['item_name' => $item['item_name'], 'category' => $category];
                    $price = (string) $item['price_per_kg'];
                    $hasValue = self::scaledInteger($price, 2) > 0;
                } else {
                    $type = $types->get($item['waste_type_id']);
                    if (! $type || ! $type->usableAt($bank->id) || ! $type->is_active) {
                        throw ValidationException::withMessages(["items.$index.waste_type_id" => 'Jenis sampah tidak tersedia.']);
                    }
                    $detail += ['waste_type_id' => $type->id, 'item_name' => $type->name, 'category' => $type->category];
                    $hasValue = $type->bernilai_jual && in_array($type->category, WasteType::INORGANIC, true);
                    $price = $prices->get($type->id)?->harga_per_kg;
                }
                if (! $hasValue) {
                    $nonValue[] = $detail;

                    continue;
                }
                if (! $price) {
                    throw ValidationException::withMessages(["items.$index.waste_type_id" => 'Belum ada harga untuk bank, jenis, dan tanggal setoran ini.']);
                }
                $subtotal = self::subtotal($grams, $price);
                if ($subtotal === 0) {
                    throw ValidationException::withMessages(["items.$index.weight_kg" => 'Berat terlalu kecil untuk menghasilkan nilai transaksi pada harga ini.']);
                }
                $totalCents += $subtotal;
                $valued[] = $detail + ['price_per_kg' => $price, 'subtotal' => self::decimal($subtotal, 2)];
            }

            $method = $data['metode_pembayaran'] ?? null;
            if ($totalCents > 0 && ! in_array($method, ['tunai', 'tabungan'], true)) {
                throw ValidationException::withMessages(['metode_pembayaran' => 'Pilih tunai atau tabungan untuk setoran bernilai jual.']);
            }

            $deposit = Deposit::create([
                'bank_id' => $bank->id, 'customer_id' => $customer->id, 'recorded_by' => $user->id,
                'deposited_at' => $data['deposited_at'], 'notes' => $data['notes'] ?? null, 'status' => 'selesai',
                'total_weight' => self::decimal($totalGrams, 3), 'total_amount' => self::decimal($totalCents, 2),
                'metode_pembayaran' => $totalCents > 0 ? $method : null,
                'request_key' => $requestKey, 'request_hash' => $requestKey ? $hash : null,
            ]);
            $deposit->items()->createMany($valued);
            $deposit->nonValueItems()->createMany($nonValue);

            if ($deposit->metode_pembayaran === 'tabungan') {
                $balance = SavingsEntry::query()->forAccount($customer->id, $bank->id)
                    ->successful()->lockForUpdate()->latest('id')->value('saldo') ?? '0.00';
                SavingsEntry::create([
                    'bank_sampah_id' => $bank->id, 'nasabah_id' => $customer->id, 'setoran_id' => $deposit->id,
                    'tanggal' => $deposit->deposited_at, 'jenis_mutasi' => 'setoran', 'kredit' => $deposit->total_amount,
                    'saldo' => self::decimal(self::scaledInteger((string) $balance, 2) + $totalCents, 2),
                    'dikonfirmasi_oleh' => $user->id, 'dikonfirmasi_pada' => now(),
                ]);
            }

            return $deposit;
        }, 3);
    }

    private function validCustomerSelection(Customer $customer, Bank $bank, User $manager, array $data): bool
    {
        if (isset($data['customer_token'])) {
            return hash_equals($customer->depositSelectionToken($manager), $data['customer_token']);
        }

        return $customer->bank_id === $bank->id || (
            hash_equals($customer->no_induk, $data['customer_number'] ?? '')
            && $customer->phone && $customer->phone === User::normalizePhone($data['customer_phone'] ?? '')
        );
    }

    public static function subtotal(int $grams, string $price): int
    {
        $cents = self::scaledInteger($price, 2);

        return intdiv($grams, 1000) * $cents + intdiv(($grams % 1000) * $cents + 500, 1000);
    }

    public static function scaledInteger(string $value, int $scale): int
    {
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        return (int) $whole * (10 ** $scale) + (int) str_pad(substr($fraction, 0, $scale), $scale, '0');
    }

    public static function decimal(int $value, int $scale): string
    {
        $factor = 10 ** $scale;

        return intdiv($value, $factor).'.'.str_pad((string) ($value % $factor), $scale, '0', STR_PAD_LEFT);
    }
}
