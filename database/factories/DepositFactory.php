<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class DepositFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'bank_id' => fn (array $attributes) => Customer::findOrFail($attributes['customer_id'])->bank_id,
            'recorded_by' => User::factory(),
            'deposited_at' => now()->toDateString(),
            'total_weight' => '1.000',
            'total_amount' => '2500.00',
        ];
    }
}
