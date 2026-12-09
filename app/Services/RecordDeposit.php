<?php

namespace App\Services;

use App\Models\Bank;
use App\Models\Customer;
use App\Models\Deposit;
use App\Models\User;
use App\Models\WasteType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RecordDeposit
{
    /**
     * @param  array{bank_id: int|string, customer_id: int|string, deposited_at: string, notes?: ?string, items: array<int, array{waste_type_id: int|string, weight_kg: string|float|int}>}  $data
     */
    public function handle(User $user, array $data): Deposit
    {
        Gate::forUser($user)->authorize('create', Deposit::class);
        Gate::forUser($user)->authorize('view', Bank::findOrFail($data['bank_id']));

        return DB::transaction(function () use ($user, $data): Deposit {
            $customer = Customer::query()->lockForUpdate()->findOrFail($data['customer_id']);
            if ($customer->bank_id !== (int) $data['bank_id']) {
                throw ValidationException::withMessages(['customer_id' => 'Nasabah harus terdaftar pada bank penerima. Setoran lintas bank menunggu validasi.']);
            }

            $types = WasteType::query()->whereIn('id', array_column($data['items'], 'waste_type_id'))->lockForUpdate()->get()->keyBy('id');
            $items = [];
            $totalGrams = 0;
            $totalCents = 0;
            foreach ($data['items'] as $index => $item) {
                $type = $types->get($item['waste_type_id']);
                if (! $type || ! $type->is_active) {
                    throw ValidationException::withMessages(["items.$index.waste_type_id" => 'Jenis sampah tidak tersedia.']);
                }

                $grams = self::scaledInteger((string) $item['weight_kg'], 3);
                $priceCents = $type->category === 'anorganik' ? self::scaledInteger($type->price_per_kg, 2) : 0;
                $subtotalCents = intdiv($grams * $priceCents + 500, 1000);
                $totalGrams += $grams;
                $totalCents += $subtotalCents;
                $items[] = [
                    'waste_type_id' => $type->id,
                    'item_name' => $type->name,
                    'category' => $type->category,
                    'weight_kg' => self::decimal($grams, 3),
                    'price_per_kg' => self::decimal($priceCents, 2),
                    'subtotal' => self::decimal($subtotalCents, 2),
                ];
            }

            $deposit = Deposit::create([
                'bank_id' => $data['bank_id'],
                'customer_id' => $customer->id,
                'recorded_by' => $user->id,
                'deposited_at' => $data['deposited_at'],
                'notes' => $data['notes'] ?? null,
                'total_weight' => self::decimal($totalGrams, 3),
                'total_amount' => self::decimal($totalCents, 2),
            ]);
            $deposit->items()->createMany($items);

            return $deposit;
        });
    }

    private static function scaledInteger(string $value, int $scale): int
    {
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        return (int) $whole * (10 ** $scale) + (int) str_pad(substr($fraction, 0, $scale), $scale, '0');
    }

    private static function decimal(int $value, int $scale): string
    {
        $factor = 10 ** $scale;

        return intdiv($value, $factor).'.'.str_pad((string) ($value % $factor), $scale, '0', STR_PAD_LEFT);
    }
}
