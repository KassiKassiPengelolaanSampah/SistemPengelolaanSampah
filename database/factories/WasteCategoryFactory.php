<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class WasteCategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'kode' => fake()->unique()->bothify('test-??##'),
            'nama_kategori' => fake()->word(),
        ];
    }
}
