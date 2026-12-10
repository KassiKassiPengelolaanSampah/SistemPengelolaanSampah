<?php

namespace Database\Factories;

use App\Models\Deposit;
use App\Models\WasteType;
use Illuminate\Database\Eloquent\Factories\Factory;

class NonValueDepositItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'setoran_id' => Deposit::factory(),
            'jenis_sampah_id' => WasteType::factory()->state(['bernilai_jual' => false]),
            'berat_kg' => 1,
            'item_name' => 'Kertas tanpa nilai',
            'category' => 'non_plastik',
        ];
    }
}
