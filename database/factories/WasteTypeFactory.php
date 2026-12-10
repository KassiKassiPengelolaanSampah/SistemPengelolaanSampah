<?php

namespace Database\Factories;

use App\Models\WasteCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

class WasteTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'kategori_id' => fn () => WasteCategory::where('kode', 'non_plastik')->sole()->id,
            'bernilai_jual' => true,
            'is_active' => true,
        ];
    }
}
