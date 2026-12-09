<?php

namespace Database\Factories;

use App\Models\Deposit;
use App\Models\WasteType;
use Illuminate\Database\Eloquent\Factories\Factory;

class DepositItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'deposit_id' => Deposit::factory(), 'waste_type_id' => WasteType::factory(),
            'item_name' => 'Botol plastik contoh', 'category' => 'anorganik',
            'weight_kg' => '1.000', 'price_per_kg' => '2500.00', 'subtotal' => '2500.00',
        ];
    }
}
