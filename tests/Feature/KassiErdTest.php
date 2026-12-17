<?php

namespace Tests\Feature;

use App\Models\Bank;
use App\Models\Customer;
use App\Models\Deposit;
use App\Models\SavingsEntry;
use App\Models\User;
use App\Models\WasteCategory;
use App\Models\WastePrice;
use App\Models\WasteType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class KassiErdTest extends TestCase
{
    use RefreshDatabase;

    public function test_effective_prices_mixed_deposits_book_b_and_savings_retries(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 10));
        $bank = Bank::factory()->create();
        $other = Bank::factory()->create();
        $manager = User::factory()->create();
        $manager->banks()->attach($bank);
        $customer = Customer::factory()->for($bank)->create();
        $cardboard = WasteType::factory()->create(['name' => 'Kardus']);
        $organic = $this->nonValue('organik');
        $residue = $this->nonValue('residu');
        $plastic = $this->nonValue('plastik');

        $this->actingAs(User::factory()->create(['role' => 'admin_sistem']));
        foreach ([['2026-12-01', 1500], ['2026-12-08', 2400], ['2026-12-05', 2000]] as [$start, $price]) {
            $this->post(route('prices.store'), [
                'bank_id' => $bank->id, 'jenis_sampah_id' => $cardboard->id,
                'berlaku_mulai' => $start, 'harga_per_kg' => $price,
            ])->assertRedirect(route('prices.index'));
        }
        $this->actingAs($manager);
        $this->assertSame(['2026-12-04', '2026-12-07', null], WastePrice::orderBy('berlaku_mulai')->pluck('berlaku_sampai')->all());
        $this->getJson(route('prices.lookup', ['bank_id' => $bank->id, 'date' => '2026-12-04']))->assertJsonPath((string) $cardboard->id, '1500.00');
        $this->getJson(route('prices.lookup', ['bank_id' => $other->id, 'date' => '2026-12-04']))->assertForbidden();

        $data = [
            'bank_id' => $bank->id, 'customer_id' => $customer->id, 'deposited_at' => '2026-12-04',
            'metode_pembayaran' => 'tabungan', 'sorted' => true, 'request_key' => (string) Str::uuid(),
            'items' => [
                ['waste_type_id' => $cardboard->id, 'weight_kg' => '1.250'],
                ['waste_type_id' => $organic->id, 'weight_kg' => '2.000'],
                ['waste_type_id' => $residue->id, 'weight_kg' => '0.500'],
                ['waste_type_id' => $plastic->id, 'weight_kg' => '0.250'],
            ],
        ];
        $this->post(route('deposits.store'), $data)->assertRedirect();
        $deposit = Deposit::sole();
        $this->get(route('deposits.show', $deposit))->assertOk()->assertSee('1.875,00')->assertSee('Tabungan');
        $this->assertSame('4.000', $deposit->total_weight);
        $this->assertSame('1875.00', $deposit->total_amount);
        $this->assertDatabaseCount('detail_setoran_sampah', 1);
        $this->assertDatabaseCount('detail_setoran_non_nilai', 3);
        $this->assertSame('1500.00', $deposit->items()->sole()->price_per_kg);
        $this->post(route('deposits.store'), $data)->assertRedirect(route('deposits.show', $deposit));
        $this->postJson(route('deposits.store'), array_replace($data, ['metode_pembayaran' => 'tunai']))->assertUnprocessable();
        $this->assertDatabaseCount('setoran_sampah', 1);
        $this->assertSame('1875.00', SavingsEntry::sole()->saldo);

        $this->post(route('deposits.store'), array_replace($data, [
            'sorted' => true, 'request_key' => (string) Str::uuid(), 'metode_pembayaran' => 'tunai', 'deposited_at' => '2026-12-05',
        ]))->assertRedirect();
        $this->assertDatabaseCount('mutasi_tabungan', 1);
        $this->get(route('savings.index', ['customer_id' => $customer->id]))->assertOk()->assertSee('Kardus')->assertSee('1.875,00');
        $this->get(route('book-b.index', ['month' => '2026-12']))->assertOk()->assertSee('Kardus')->assertSee('2.500,00')->assertSee($plastic->name)->assertDontSee($organic->name);
        $filtered = $this->get(route('book-b.index', ['month' => '2026-12', 'type_id' => $cardboard->id]))->assertOk()->viewData('rows');
        $this->assertSame([$cardboard->id], $filtered->pluck('jenis_sampah_id')->unique()->values()->all());
        $this->get(route('book-b.export', ['month' => '2026-12']))->assertDownload('buku-b-2026-12.csv');
        $this->get(route('book-b.export', ['bank_id' => $other->id]))->assertForbidden();
    }

    public function test_book_b_keeps_different_prices_on_the_same_day_and_excludes_pending_deposits(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 10));
        $bank = Bank::factory()->create();
        $user = User::factory()->create();
        $user->banks()->attach($bank);
        $customer = Customer::factory()->for($bank)->create();
        $type = WasteType::factory()->create(['name' => 'Kardus']);
        foreach ([['selesai', 1500], ['selesai', 1800], ['pending', 9999]] as [$status, $price]) {
            $deposit = Deposit::create([
                'bank_id' => $bank->id, 'customer_id' => $customer->id, 'recorded_by' => $user->id,
                'deposited_at' => '2026-12-09', 'total_weight' => 1, 'total_amount' => $price, 'status' => $status,
            ]);
            $deposit->items()->create([
                'waste_type_id' => $type->id, 'item_name' => $type->name, 'category' => 'non_plastik',
                'weight_kg' => 1, 'price_per_kg' => $price, 'subtotal' => $price,
            ]);
        }

        $rows = $this->actingAs($user)->get(route('book-b.index', ['month' => '2026-12']))
            ->assertOk()->viewData('rows');
        $this->assertCount(2, $rows);
        $this->assertEquals([1500, 1800], $rows->pluck('harga_per_kg')->all());
    }

    public function test_period_monitoring_and_unit_sales_use_separate_transactions(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 10));
        $bank = Bank::factory()->create();
        $other = Bank::factory()->create();
        $manager = User::factory()->create();
        $manager->banks()->attach($bank);
        $customer = Customer::factory()->for($bank)->create();
        $type = $this->nonValue('residu');
        $sell = WasteType::factory()->create();
        $kelurahan = User::factory()->create(['role' => 'kelurahan']);

        $this->actingAs($manager)->post(route('deposits.store'), [
            'bank_id' => $bank->id, 'customer_id' => $customer->id, 'deposited_at' => '2026-11-30',
            'sorted' => true, 'request_key' => (string) Str::uuid(), 'items' => [['waste_type_id' => $type->id, 'weight_kg' => '1.500']],
        ])->assertRedirect();
        $data = [
            'bank_id' => $bank->id, 'date' => '2026-12-01', 'destination' => 'TPA Contoh', 'process' => 'tpa', 'type_id' => $type->id, 'weight' => '1.500',
            'items' => [['waste_type_id' => $type->id, 'weight_kg' => '1.500']],
        ];
        $this->post(route('processing.store'), $data)->assertRedirect(route('processing.index'));
        $this->get(route('processing.index'))->assertOk()->assertSee('TPA Contoh');
        $this->postJson(route('processing.store'), array_replace($data, ['bank_id' => $other->id]))->assertForbidden();
        $this->post(route('sales.store'), array_replace($data, [
            'destination' => 'Unit Contoh', 'items' => [['waste_type_id' => $sell->id, 'weight_kg' => '2.000', 'price_per_kg' => '2000.00']],
        ]))->assertRedirect(route('sales.index'));
        $this->get(route('sales.index'))->assertOk()->assertSee('Unit Contoh')->assertSee('4.000,00');
        $this->assertDatabaseCount('mutasi_tabungan', 0);
        $this->assertDatabaseCount('penjualan_sampah', 1);
        $this->actingAs($kelurahan);
        $november = $this->get(route('reports.index', ['month' => '2026-11']))->assertOk()->viewData('rows');
        $december = $this->get(route('reports.index', ['month' => '2026-12']))->assertOk()->viewData('rows');
        $this->assertCount(2, $december);
        $this->assertEquals(1.5, $november->sum('weight'));
        $this->assertEquals(0, $november->sum('disposed'));
        $this->assertEquals(0, $december->sum('weight'));
        $this->assertEquals(1.5, $december->sum('disposed'));
        $this->postJson(route('processing.store'), $data)->assertForbidden();
        $this->get(route('savings.index'))->assertForbidden();
    }

    public function test_inline_type_creation_returns_selectable_item_and_limits_roles(): void
    {
        $bank = Bank::factory()->create();
        $manager = User::factory()->create();
        $manager->banks()->attach($bank);
        $customer = Customer::factory()->for($bank)->create();
        $data = [
            'name' => 'Kertas campur', 'kategori_id' => WasteCategory::where('kode', 'non_plastik')->sole()->id,
            'bernilai_jual' => 0, 'is_active' => 1,
        ];
        $type = $this->actingAs($manager)->postJson(route('waste-types.store'), $data)
            ->assertCreated()->assertJsonPath('name', $data['name'])->json('id');
        $this->post(route('deposits.store'), [
            'bank_id' => $bank->id, 'customer_id' => $customer->id, 'deposited_at' => today()->toDateString(),
            'sorted' => true, 'request_key' => (string) Str::uuid(), 'items' => [['waste_type_id' => $type, 'weight_kg' => '1.000']],
        ])->assertRedirect();
        $this->assertDatabaseHas('detail_setoran_non_nilai', ['jenis_sampah_id' => $type]);
        $this->actingAs(User::factory()->create(['role' => 'kelurahan']))->postJson(route('waste-types.store'), $data)->assertForbidden();
    }

    public function test_upgrade_preserves_legacy_ids_prices_precision_and_bank_assignment(): void
    {
        DB::table('kategori_sampah')->delete();
        $user = User::factory()->create();
        DB::table('banks')->insert(['id' => 71, 'code' => 'OLD', 'name' => 'Bank lama', 'address' => 'Alamat lama']);
        DB::table('bank_user')->insert(['bank_id' => 71, 'user_id' => $user->id]);
        DB::table('customers')->insert(['id' => 72, 'bank_id' => 71, 'name' => 'Nasabah lama', 'address' => 'Alamat lama', 'rt' => '02']);
        DB::table('waste_types')->insert([
            ['id' => 73, 'name' => 'Botol PET', 'category' => 'anorganik', 'price_per_kg' => '4000.00'],
            ['id' => 74, 'name' => 'Organik lama', 'category' => 'organik', 'price_per_kg' => 0],
        ]);
        DB::table('deposits')->insert([
            'id' => 75, 'bank_id' => 71, 'customer_id' => 72, 'recorded_by' => $user->id,
            'deposited_at' => '2026-11-30', 'total_weight' => '1.333', 'total_amount' => '999.00',
        ]);
        DB::table('deposit_items')->insert([
            ['id' => 76, 'deposit_id' => 75, 'waste_type_id' => 73, 'item_name' => 'PET lama', 'category' => 'anorganik', 'weight_kg' => '0.333', 'price_per_kg' => '3000.00', 'subtotal' => '999.00'],
            ['id' => 77, 'deposit_id' => 75, 'waste_type_id' => 74, 'item_name' => 'Organik lama', 'category' => 'organik', 'weight_kg' => '1.000', 'price_per_kg' => 0, 'subtotal' => 0],
        ]);
        $migration = require database_path('migrations/2026_12_10_214941_migrate_legacy_waste_bank_data.php');
        $migration->up();

        $this->assertSame(71, $user->fresh()->bank_sampah_id);
        $this->assertTrue($user->fresh()->canAccessBank(71));
        $this->assertSame('02', Customer::findOrFail(72)->rt);
        $deposit = Deposit::findOrFail(75);
        $this->assertSame('1.333', $deposit->total_weight);
        $this->assertNull($deposit->metode_pembayaran);
        $this->assertSame('3000.00', $deposit->items()->findOrFail(76)->price_per_kg);
        $this->assertSame('plastik', $deposit->items()->findOrFail(76)->category);
        $this->assertSame('1.000', $deposit->nonValueItems()->findOrFail(77)->weight_kg);
        $this->assertSame('4000.00', WastePrice::sole()->harga_per_kg);
        $this->assertDatabaseCount('mutasi_tabungan', 0);
        $this->assertDatabaseCount('deposit_items', 2);
    }

    public function test_versioned_session_and_customer_api_share_bank_authorization(): void
    {
        $bank = Bank::factory()->create();
        $other = Bank::factory()->create();
        $publicId = Customer::factory()->for($bank)->create()->id;
        $foreignId = Customer::factory()->for($other)->create()->id;
        $manager = User::factory()->create(['password' => 'demo-testing-password']);
        $manager->banks()->attach($bank);

        $this->getJson('/api/v1/nasabah')->assertUnauthorized();
        $this->getJson('/api/v1/session/token')->assertJsonStructure(['csrf_token']);
        $this->postJson('/api/v1/session', ['email' => $manager->email, 'password' => 'demo-testing-password'])->assertOk()->assertJsonPath('role', 'pengelola');
        $this->getJson('/api/v1/session')->assertOk()->assertJsonPath('id', $manager->id);
        $this->getJson('/api/v1/nasabah')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/nasabah/'.$publicId)->assertOk()->assertJsonPath('data.bank_sampah_id', $bank->id);
        $this->getJson('/api/v1/nasabah/'.$foreignId)->assertForbidden();
        $type = WasteType::factory()->create();
        $this->getJson('/api/v1/jenis-sampah/'.$type->id)->assertOk()->assertJsonPath('data.id', $type->id);
        $this->deleteJson('/api/v1/session')->assertNoContent();
        $this->assertGuest();
    }

    private function nonValue(string $category): WasteType
    {
        return WasteType::factory()->create([
            'kategori_id' => WasteCategory::where('kode', $category)->sole()->id,
            'bernilai_jual' => false,
        ]);
    }
}
