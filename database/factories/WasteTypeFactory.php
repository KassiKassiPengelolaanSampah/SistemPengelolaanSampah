<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class WasteTypeFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->unique()->words(3, true), 'category' => 'anorganik', 'price_per_kg' => '2500.00', 'is_active' => true];
    }
}
