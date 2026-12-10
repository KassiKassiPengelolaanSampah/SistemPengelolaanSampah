<?php

namespace Database\Factories;

use App\Models\Bank;
use Illuminate\Database\Eloquent\Factories\Factory;

class CustomerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'bank_sampah_id' => Bank::factory(), 'name' => fake()->name(), 'address' => fake()->address(),
            'phone' => '081234567890', 'rt' => '01', 'rw' => '01', 'no_induk' => fake()->unique()->bothify('NSB-######'),
        ];
    }
}
