<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

class SavingsEntryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nasabah_id' => Customer::factory(),
            'bank_sampah_id' => fn (array $attributes) => Customer::findOrFail($attributes['nasabah_id'])->bank_id,
            'tanggal' => now(),
            'jenis_mutasi' => 'penyesuaian',
            'kredit' => 2500,
            'saldo' => 2500,
        ];
    }
}
