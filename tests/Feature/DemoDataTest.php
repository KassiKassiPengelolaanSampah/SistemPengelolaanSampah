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
        $this->assertDatabaseCount('bank_sampah', 8);
        $this->assertDatabaseCount('users', 9);
        $this->assertDatabaseMissing('users', ['email' => 'admin@kassi.test']);
        $this->assertDatabaseCount('nasabah', 8);
        $this->assertDatabaseCount('setoran_sampah', 8);
        $this->assertDatabaseCount('detail_setoran_sampah', 8);
        $this->assertDatabaseCount('detail_setoran_non_nilai', 16);
        $this->assertDatabaseCount('bank_sampah_user', 8);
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
        $this->assertDatabaseCount('bank_sampah', 0);
    }
}
