<?php

namespace Tests\Feature;

use App\Models\Bank;
use App\Models\Deposit;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_creates_eight_assigned_banks_and_can_be_run_twice(): void
    {
        config(['kassi.demo_password' => 'KassiDemo!2026']);
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);
        $this->assertDatabaseCount('banks', 8);
        $this->assertDatabaseCount('users', 9);
        $this->assertDatabaseCount('customers', 8);
        $this->assertDatabaseCount('deposits', 8);
        $this->assertDatabaseCount('deposit_items', 24);
        $this->assertDatabaseCount('bank_user', 8);
        $this->assertSame('3.750', Deposit::first()->total_weight);
        $this->assertSame(8, Bank::query()->accessibleTo(User::where('role', 'kelurahan')->sole())->count());
        $manager = User::where('email', 'pengelola1@kassi.test')->sole();
        $this->assertSame(1, Bank::query()->accessibleTo($manager)->count());
    }

    public function test_demo_accounts_are_not_seeded_in_production(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        config(['kassi.demo_password' => 'KassiDemo!2026']);
        $this->app->make(DatabaseSeeder::class)->run();
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('banks', 0);
    }
}
