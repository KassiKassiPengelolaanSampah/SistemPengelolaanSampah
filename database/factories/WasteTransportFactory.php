<?php

namespace Database\Factories;

use App\Models\Bank;
use Illuminate\Database\Eloquent\Factories\Factory;

class WasteTransportFactory extends Factory
{
    public function definition(): array
    {
        return [
            'bank_sampah_id' => Bank::factory(),
            'tanggal_angkut' => now(),
            'tujuan' => fake()->company(),
        ];
    }
}
