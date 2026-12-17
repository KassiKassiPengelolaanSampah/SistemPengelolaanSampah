<?php

namespace App\Services;

use App\Models\Bank;
use App\Models\WastePrice;
use App\Models\WasteType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EffectiveWastePrice
{
    public function onDate(int $bankId, string $date): Builder
    {
        return WastePrice::query()->where('bank_sampah_id', $bankId)
            ->where('berlaku_mulai', '<=', $date)
            ->where(fn (Builder $query) => $query->whereNull('berlaku_sampai')->orWhere('berlaku_sampai', '>=', $date));
    }

    public function add(Bank $bank, WasteType $type, string $start, string $price): WastePrice
    {
        return DB::transaction(function () use ($bank, $type, $start, $price): WastePrice {
            Bank::query()->lockForUpdate()->findOrFail($bank->id);
            $type = WasteType::query()->lockForUpdate()->findOrFail($type->id);
            if (! $type->usableAt($bank->id) || ! $type->bernilai_jual || ! $type->is_active) {
                throw ValidationException::withMessages(['jenis_sampah_id' => 'Pilih jenis aktif yang bernilai jual.']);
            }
            $prices = WastePrice::query()->where('bank_sampah_id', $bank->id)->where('jenis_sampah_id', $type->id);
            if ((clone $prices)->where('berlaku_mulai', $start)->exists()) {
                throw ValidationException::withMessages(['berlaku_mulai' => 'Harga untuk tanggal mulai tersebut sudah tercatat.']);
            }
            $previous = (clone $prices)->where('berlaku_mulai', '<', $start)->latest('berlaku_mulai')->first();
            $next = (clone $prices)->where('berlaku_mulai', '>', $start)->oldest('berlaku_mulai')->first();
            if ($previous && ($previous->berlaku_sampai === null || $previous->berlaku_sampai >= $start)) {
                $previous->update(['berlaku_sampai' => CarbonImmutable::parse($start)->subDay()->toDateString()]);
            }

            return WastePrice::create([
                'bank_sampah_id' => $bank->id,
                'jenis_sampah_id' => $type->id,
                'harga_per_kg' => $price,
                'berlaku_mulai' => $start,
                'berlaku_sampai' => $next ? CarbonImmutable::parse($next->berlaku_mulai)->subDay()->toDateString() : null,
            ]);
        }, 3);
    }
}
