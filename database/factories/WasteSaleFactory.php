<?php

namespace Database\Factories;

use App\Models\Bank;
use Illuminate\Database\Eloquent\Factories\Factory;

class WasteSaleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'bank_sampah_id' => Bank::factory(),
            'tanggal' => now(),
            'nama_pembeli' => fake()->company(),
            'total_berat' => 1,
            'total_harga' => 2500,
        ];
    }
}
