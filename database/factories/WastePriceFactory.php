<?php

namespace Database\Factories;

use App\Models\Bank;
use App\Models\WasteType;
use Illuminate\Database\Eloquent\Factories\Factory;

class WastePriceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'bank_sampah_id' => Bank::factory(),
            'jenis_sampah_id' => WasteType::factory(),
            'harga_per_kg' => 2500,
            'berlaku_mulai' => today()->toDateString(),
        ];
    }
}
