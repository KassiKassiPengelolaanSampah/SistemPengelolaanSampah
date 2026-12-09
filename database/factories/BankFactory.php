<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class BankFactory extends Factory
{
    public function definition(): array
    {
        return ['code' => strtoupper(fake()->unique()->bothify('BS-####??')), 'name' => 'Bank '.fake()->unique()->city(), 'address' => fake()->address()];
    }
}
