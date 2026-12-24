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

        $this->actingAs(User::factory()->create(['role' => 'kelurahan']));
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
        $this->get(route('book-b.index', ['month' => '2026-12']))->assertOk()->assertSee('Unduh Excel')->assertDontSee('CSV')->assertSee('Kardus')->assertSee('2.500,00')->assertSee($plastic->name)->assertDontSee($organic->name);
        $filtered = $this->get(route('book-b.index', ['month' => '2026-12', 'type_id' => $cardboard->id]))->assertOk()->viewData('rows');
        $this->assertSame([$cardboard->id], $filtered->pluck('jenis_sampah_id')->unique()->values()->all());
        $sheet = $this->bookBSheet(['month' => '2026-12']);
        $this->assertStringContainsString('Semua jenis', $sheet);
        $this->assertStringContainsString('—', $sheet);
        $this->assertStringContainsString('<f>SUBTOTAL(109,D6:D9)</f><v>3</v>', $sheet);
        $this->assertStringContainsString('<f>SUBTOTAL(109,F6:F9)</f><v>4375</v>', $sheet);

        $sheet = $this->bookBSheet(['month' => '2026-12', 'bank_id' => $bank->id, 'type_id' => $cardboard->id]);
        $this->assertStringContainsString('Kardus', $sheet);
        $this->assertStringContainsString('<f>SUBTOTAL(109,D6:D7)</f><v>2.5</v>', $sheet);
        $this->assertStringContainsString('autoFilter ref="A5:F7"', $sheet);
        $searched = $this->bookBSheet(['month' => '2026-12', 'search' => 'ardU']);
        $this->assertStringContainsString('Kardus', $searched);
        $this->assertStringContainsString('autoFilter ref="A5:F7"', $searched);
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
        foreach ([['selesai', 1500, ' KarDus '], ['selesai', 1500, 'kardus'], ['selesai', 1800, 'KARDUS'], ['pending', 9999, 'Kardus']] as [$status, $price, $name]) {
            $deposit = Deposit::create([
                'bank_id' => $bank->id, 'customer_id' => $customer->id, 'recorded_by' => $user->id,
                'deposited_at' => '2026-12-09', 'total_weight' => 1, 'total_amount' => $price, 'status' => $status,
            ]);
            $deposit->items()->create([
                'waste_type_id' => $type->id, 'item_name' => $name, 'category' => 'non_plastik',
                'weight_kg' => 1, 'price_per_kg' => $price, 'subtotal' => $price,
            ]);
        }

        $rows = $this->actingAs($user)->get(route('book-b.index', ['month' => '2026-12', 'search' => 'kArDus']))
            ->assertOk()->assertDontSee('<th>Bank penerima</th>', false)
            ->assertSee('rowspan="2">Kardus</th>', false)
            ->assertSeeTextInOrder(['Kardus', '2,000', 'Rp 1.500,00', 'Rp 3.000,00', '1,000', 'Rp 1.800,00'])
            ->assertDontSeeText('Rp 9.999,00')->viewData('rows');
        $this->assertCount(2, $rows);
        $this->assertEquals([1500, 1800], $rows->pluck('harga_per_kg')->all());
        $this->assertEquals([2, 1], $rows->pluck('berat_kg')->all());
        $this->assertEquals([3000, 1800], $rows->pluck('subtotal')->all());

        $this->actingAs(User::factory()->create(['role' => 'kelurahan']));
        $this->get(route('book-b.index', ['month' => '2026-12']))->assertOk()
            ->assertSee('<th>Bank penerima</th>', false)->assertSeeText($bank->name);
        $sheet = $this->bookBSheet(['month' => '2026-12']);
        $this->assertStringContainsString('Periode Desember 2026', $sheet);
        $this->assertStringContainsString('<f>SUBTOTAL(109,F6:F7)</f><v>4800</v>', $sheet);
        $this->assertSame(2, substr_count($sheet, '>Kardus<'));
        $this->assertStringNotContainsString('9999', $sheet);

        $empty = $this->bookBSheet(['month' => '2026-11', 'bank_id' => $bank->id]);
        $this->assertStringContainsString('Tidak ada setoran untuk filter ini.', $empty);
        $this->assertStringNotContainsString('<f>', $empty);
    }

    public function test_book_b_matches_spelling_variants_without_losing_qualifiers_or_price_breakdowns(): void
    {
        $bank = Bank::factory()->create();
        $manager = User::factory()->create();
        $manager->banks()->attach($bank);
        $customer = Customer::factory()->for($bank)->create();
        $items = [
            ['Kardus', 4, 1000], [' krdusss ', 4, 5000], ['KARDUS', 10, 10000],
            ['Kaleng', 5, 2000], ['Kalengg', 5, 2000],
            ['Kardus Bekas', 2, 1000], ['Kardus A', 1, 1000],
        ];
        foreach ($items as [$name, $weight, $price]) {
            $deposit = Deposit::create([
                'bank_id' => $bank->id, 'customer_id' => $customer->id, 'recorded_by' => $manager->id,
                'deposited_at' => '2026-12-24', 'total_weight' => $weight, 'total_amount' => $weight * $price, 'status' => 'selesai',
            ]);
            $deposit->items()->create([
                'item_name' => $name, 'category' => 'non_plastik',
                'weight_kg' => $weight, 'price_per_kg' => $price, 'subtotal' => $weight * $price,
            ]);
        }

        $filters = ['month' => '2026-12'];
        $rows = $this->actingAs($manager)->get(route('book-b.index', $filters))->assertOk()
            ->assertSee('rowspan="3">Kardus</th>', false)->assertSeeText('Kaleng')
            ->assertSeeText('Kardus Bekas')->assertSeeText('Kardus A')
            ->assertDontSeeText('Krdusss')->assertDontSeeText('Kalengg')->viewData('rows');
        $this->assertCount(6, $rows);
        $kaleng = $rows->getCollection()->where('item_key', 'kaleng')->sole();
        $this->assertEquals(10, $kaleng->berat_kg);
        $this->assertEquals(20000, $kaleng->subtotal);

        $filtered = $this->get(route('book-b.index', $filters + ['search' => 'kardus']))
            ->assertOk()->viewData('rows')->getCollection()->where('item_key', 'kardus');
        $this->assertEquals([1000, 5000, 10000], $filtered->pluck('harga_per_kg')->all());
        $this->assertEquals(18, $filtered->sum('berat_kg'));
        $this->assertEquals(124000, $filtered->sum('subtotal'));
        $this->get(route('book-b.index', $filters + ['search' => 'Krdusss']))
            ->assertOk()->assertSee('rowspan="3">Kardus</th>', false)->assertDontSeeText('Kaleng');
        $this->get(route('book-b.index', $filters + ['search' => 'Kaalengg']))
            ->assertOk()->assertSeeText('Kaleng')->assertSeeText('10,000')->assertDontSeeText('Kardus');

        $sheet = $this->bookBSheet($filters);
        $this->assertSame(3, substr_count($sheet, '>Kardus<'));
        $this->assertSame(1, substr_count($sheet, '>Kaleng<'));
        $this->assertStringContainsString('>Kardus Bekas<', $sheet);
        $this->assertStringContainsString('<f>SUBTOTAL(109,F6:F11)</f><v>147000</v>', $sheet);
    }

    public function test_book_b_prefers_the_correct_phrase_even_when_a_typo_was_recorded_first(): void
    {
        $bank = Bank::factory()->create();
        $manager = User::factory()->create();
        $manager->banks()->attach($bank);
        $customer = Customer::factory()->for($bank)->create();
        foreach ([['Btol Bekas', 5, 1000], ['Botol Bekas', 4, 2000], ['Botol', 5, 2000], ['Botol A', 1, 2000]] as [$name, $weight, $price]) {
            $deposit = Deposit::create([
                'bank_id' => $bank->id, 'customer_id' => $customer->id, 'recorded_by' => $manager->id,
                'deposited_at' => '2026-12-24', 'total_weight' => $weight, 'total_amount' => $weight * $price, 'status' => 'selesai',
            ]);
            $deposit->items()->create([
                'item_name' => $name, 'category' => 'plastik',
                'weight_kg' => $weight, 'price_per_kg' => $price, 'subtotal' => $weight * $price,
            ]);
        }

        $filters = ['month' => '2026-12'];
        $this->actingAs($manager)->get(route('book-b.index', $filters))->assertOk()
            ->assertSee('rowspan="2">Botol Bekas</th>', false)
            ->assertSee('rowspan="1">Botol</th>', false)->assertSeeText('Botol A')
            ->assertDontSeeText('Btol Bekas');
        foreach (['Botol Bekas', 'btol bekas'] as $search) {
            $rows = $this->get(route('book-b.index', $filters + ['search' => $search]))
                ->assertOk()->assertSee('rowspan="2">Botol Bekas</th>', false)->viewData('rows');
            $this->assertSame(['botol bekas', 'botol bekas'], $rows->pluck('item_key')->all());
            $this->assertEquals([1000, 2000], $rows->pluck('harga_per_kg')->all());
            $this->assertEquals([5, 4], $rows->pluck('berat_kg')->all());
            $this->assertEquals(13000, $rows->sum('subtotal'));
        }

        $sheet = $this->bookBSheet($filters + ['search' => 'Botol Bekas']);
        $this->assertSame(2, substr_count(Str::after($sheet, '<row r="5"'), '>Botol Bekas<'));
        $this->assertStringNotContainsString('Btol Bekas', $sheet);
        $this->assertStringContainsString('<f>SUBTOTAL(109,F6:F7)</f><v>13000</v>', $sheet);
    }

    public function test_residue_disposal_is_reported_in_its_own_month_without_affecting_savings(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 10));
        $bank = Bank::factory()->create();
        $other = Bank::factory()->create();
        $manager = User::factory()->create();
        $manager->banks()->attach($bank);
        $customer = Customer::factory()->for($bank)->create();
        $type = $this->nonValue('residu');
        $kelurahan = User::factory()->create(['role' => 'kelurahan']);

        $this->actingAs($manager)->post(route('deposits.store'), [
            'bank_id' => $bank->id, 'customer_id' => $customer->id, 'deposited_at' => '2026-11-30',
            'sorted' => true, 'request_key' => (string) Str::uuid(), 'items' => [['waste_type_id' => $type->id, 'weight_kg' => '1.500']],
        ])->assertRedirect();
        $data = [
            'bank_id' => $bank->id, 'date' => '2026-12-01', 'destination' => 'TPA Contoh',
            'weight' => '1.500',
        ];
        $this->post(route('processing.store'), $data)->assertRedirect(route('processing.index'));
        $this->get(route('processing.index'))->assertOk()->assertSee('TPA Contoh')
            ->assertSeeText('Simpan catatan')->assertDontSee('<<<<<<<', false)->assertDontSeeText('Tambah jenis residu');
        $this->postJson(route('processing.store'), array_replace($data, ['bank_id' => $other->id]))->assertForbidden();
        $this->assertDatabaseCount('mutasi_tabungan', 0);
        $this->assertDatabaseHas('pengolahan_sampah', ['proses' => 'tpa', 'jenis_sampah_id' => null, 'tujuan' => 'TPA Contoh', 'berat_kg' => 1.5]);

        $type->update(['name' => 'Residu sortir lama']);
        DB::table('pengolahan_sampah')->insert([
            'bank_sampah_id' => $bank->id, 'jenis_sampah_id' => $type->id,
            'recorded_by' => $manager->id, 'tanggal' => '2026-10-01', 'proses' => 'tpa',
            'berat_kg' => 2, 'tujuan' => 'TPA Catatan Lama',
        ]);

        DB::table('pengolahan_sampah')->insert([
            'bank_sampah_id' => $bank->id, 'jenis_sampah_id' => $this->nonValue('organik')->id,
            'recorded_by' => $manager->id, 'tanggal' => '2026-12-01', 'proses' => 'kompos',
            'berat_kg' => 10, 'hasil_kompos_kg' => 5, 'tujuan' => 'Kebun lama',
        ]);
        $this->actingAs($kelurahan)->get(route('processing.index'))->assertOk()
            ->assertSee('TPA Contoh')->assertSee('Residu sortir lama')->assertSee('TPA Catatan Lama')
            ->assertDontSee('Kebun lama')->assertDontSee('Simpan catatan')->assertDontSeeText('Tambah jenis residu')
            ->assertDontSee('Penjualan ke Unit')->assertDontSee('Kompos');
        $excel = $this->get(route('reports.excel', ['month' => '2026-12']))->assertOk()->getContent();
        $sheet = $this->firstWorksheet($excel, 'Setoran');
        $this->assertStringContainsString('Residu ke TPA (kg)', $sheet);
        $this->assertStringNotContainsString('Kompos', $sheet);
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
        $this->actingAs(User::factory()->create(['role' => 'masyarakat']))->postJson(route('waste-types.store'), $data)->assertForbidden();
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

    /** @param array{month: string, bank_id?: int, type_id?: int, search?: string} $filters */
    private function bookBSheet(array $filters): string
    {
        $excel = $this->get(route('book-b.export', $filters))->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->assertDownload('buku-b-'.$filters['month'].'.xlsx')->getContent();
        $sheet = $this->firstWorksheet($excel, 'Buku B');
        $this->assertStringContainsString('Rekap anorganik', $sheet);

        return $sheet;
    }

    private function nonValue(string $category): WasteType
    {
        return WasteType::factory()->create([
            'kategori_id' => WasteCategory::where('kode', $category)->sole()->id,
            'bernilai_jual' => false,
        ]);
    }
}
