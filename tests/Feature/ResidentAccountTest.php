<?php

namespace Tests\Feature;

use App\Models\Bank;
use App\Models\Customer;
use App\Models\Deposit;
use App\Models\User;
use App\Models\WasteCategory;
use App\Models\WasteType;
use App\Services\EffectiveWastePrice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;
use ZipArchive;

class ResidentAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_is_unique_and_resident_login_is_read_only(): void
    {
        $bank = Bank::factory()->create();
        $manager = User::factory()->create();
        $manager->banks()->attach($bank);
        $form = [
            'name' => 'Warga Satu', 'address' => 'Jalan Contoh', 'phone' => '+6281234567890',
            'no_kk' => '1234567890123456', 'rt' => '001', 'rw' => '002', 'jumlah_anggota_kk' => 3,
            'password' => 'password-test', 'password_confirmation' => 'password-test',
        ];
        $this->actingAs($manager)->post(route('customers.store'), $form)->assertRedirect(route('customers.index'));
        $customer = Customer::sole();
        $this->assertSame($bank->id, $customer->bank_id);
        $manager->banks()->attach($other = Bank::factory()->create());
        $this->postJson(route('customers.store'), ['bank_id' => $other->id] + $form)->assertJsonValidationErrors(['no_kk', 'phone']);
        $this->assertDatabaseCount('nasabah', 1);
        $this->post(route('logout'));
        $this->post(route('login.store'), ['email' => '081234567890', 'password' => 'password-test'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs(User::findOrFail($customer->user_id));
        $this->get(route('dashboard'))->assertOk()->assertSee($customer->no_induk)->assertDontSee('Catat setoran');
        $this->get(route('customers.index'))->assertForbidden();
        $this->getJson('/api/v1/nasabah')->assertForbidden();
        $this->postJson(route('savings.withdraw'), [])->assertForbidden();
        $this->postJson(route('deposits.store'), [])->assertForbidden();
        $this->get(route('book-b.index'))->assertForbidden();
        $this->get(route('processing.index'))->assertForbidden();
    }

    public function test_cross_bank_savings_are_isolated_and_withdrawal_is_idempotent(): void
    {
        $this->freezeTime();
        $bank = Bank::factory()->create(['name' => 'Bank A']);
        $other = Bank::factory()->create(['name' => 'Bank B']);
        $manager = User::factory()->create();
        $manager->banks()->attach($other);
        $resident = User::factory()->create(['role' => 'masyarakat']);
        $customer = Customer::factory()->for($bank)->create(['user_id' => $resident->id]);
        $type = WasteType::factory()->create();
        app(EffectiveWastePrice::class)->add($other, $type, today()->toDateString(), '3000.00');
        $this->actingAs($manager)->postJson(route('customers.lookup'), ['number' => $customer->no_induk, 'phone' => $customer->phone])
            ->assertOk()->assertJsonPath('id', $customer->id);
        $account = ['bank_id' => $other->id, 'customer_id' => $customer->id];
        $deposit = $account + [
            'customer_number' => $customer->no_induk, 'customer_phone' => $customer->phone,
            'deposited_at' => today()->toDateString(), 'metode_pembayaran' => 'tabungan',
            'request_key' => (string) Str::uuid(),
            'items' => [['waste_type_id' => $type->id, 'weight_kg' => '2.000']],
        ];
        $this->postJson(route('deposits.store'), $deposit)->assertJsonValidationErrors('sorted');
        $this->post(route('deposits.store'), ['sorted' => true] + $deposit)->assertRedirect();
        $this->assertDatabaseHas('mutasi_tabungan', ['saldo' => 6000, 'bank_sampah_id' => $other->id]);
        $withdrawal = $account + ['amount' => '1500.25', 'request_key' => (string) Str::uuid()];
        $this->postJson(route('savings.withdraw'), ['bank_id' => $bank->id] + $withdrawal)->assertForbidden();
        $this->post(route('savings.withdraw'), $withdrawal)->assertRedirect();
        $this->post(route('savings.withdraw'), $withdrawal)->assertRedirect();
        $this->assertDatabaseCount('mutasi_tabungan', 2);
        $this->assertDatabaseHas('mutasi_tabungan', ['saldo' => 4499.75, 'debit' => 1500.25]);
        $this->postJson(route('savings.withdraw'), ['amount' => '4500', 'request_key' => (string) Str::uuid()] + $account)->assertJsonValidationErrors('amount');
        $foreign = Customer::factory()->for($other)->create(['name' => 'Warga Rahasia']);
        $this->post(route('deposits.store'), ['sorted' => true, 'customer_id' => $foreign->id, 'request_key' => (string) Str::uuid()] + $deposit)->assertRedirect();
        $this->actingAs($resident)->get(route('dashboard'))->assertOk()->assertSee('Bank B')->assertSee('6.000,00')->assertDontSee('Warga Rahasia');
        $this->get(route('deposits.show', Deposit::latest('id')->first()))->assertForbidden();
        $this->get(route('savings.index'))->assertOk()->assertSee('4.499,75')->assertDontSee('Warga Rahasia');
        $this->get(route('savings.pdf', ['customer_id' => $foreign->id] + $account))->assertForbidden();
        $pdf = $this->get(route('savings.pdf', $account))->assertOk()->assertDownload()->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString(bin2hex('4.499,75'), $pdf);
        $this->get(route('reports.excel', ['bank_id' => $bank->id]))->assertForbidden();
        $excel = $this->get(route('reports.excel'))->assertOk()->assertDownload()->getContent();
        $file = tempnam(sys_get_temp_dir(), 'xlsx');
        try {
            file_put_contents($file, $excel);
            $zip = new ZipArchive;
            $this->assertTrue($zip->open($file));
            $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
            $this->assertStringContainsString('Bank B', $sheet);
            $this->assertStringContainsString('<v>6000</v>', $sheet);
            $this->assertStringNotContainsString('12000', $sheet);
            $this->assertStringContainsString('1500.25', $sheet);
            $zip->close();
        } finally {
            unlink($file);
        }
    }

    public function test_kelurahan_filters_cash_and_savings_by_receiving_bank_and_month(): void
    {
        $this->freezeTime();
        $kelurahan = User::factory()->create(['role' => 'kelurahan']);
        $bank = Bank::factory()->create();
        $other = Bank::factory()->create();
        $customer = Customer::factory()->for($bank)->create();
        $manager = User::factory()->create();
        foreach ([[$bank, 'tunai', 1250], [$other, 'tabungan', 5000]] as [$receiver, $method, $value]) {
            Deposit::factory()->create([
                'bank_id' => $receiver->id, 'customer_id' => $customer->id, 'recorded_by' => $manager->id,
                'metode_pembayaran' => $method, 'total_amount' => $value, 'deposited_at' => today(),
            ]);
        }
        $overview = $this->actingAs($kelurahan)->get(route('dashboard'))->assertOk()->viewData('rows');
        $this->assertEquals(1250, $overview->sum('cash'));
        $this->assertEquals(5000, $overview->sum('saved'));
        $filtered = $this->get(route('dashboard', ['bank_id' => $other->id]))->assertOk()->viewData('rows');
        $this->assertCount(1, $filtered);
        $this->assertEquals(0, $filtered->sum('cash'));
        $this->assertEquals(5000, $filtered->sum('saved'));
        $this->get(route('reports.excel', ['bank_id' => $other->id]))->assertOk()->assertDownload();
    }

    public function test_each_bank_can_enter_the_same_type_without_sharing_prices_or_catalog_changes(): void
    {
        $bank = Bank::factory()->create();
        $other = Bank::factory()->create();
        $manager = User::factory()->create();
        $manager->banks()->attach($bank);
        $second = User::factory()->create();
        $second->banks()->attach($other);
        $data = [
            'name' => 'PET bening', 'kategori_id' => WasteCategory::where('kode', 'plastik')->sole()->id,
            'bernilai_jual' => 1, 'is_active' => 1,
        ];
        $id = $this->actingAs($manager)->postJson(route('waste-types.store'), $data)->assertCreated()->json('id');
        $this->get(route('waste-types.edit', $id))->assertForbidden();
        $this->actingAs($second)->get(route('waste-types.index'))->assertForbidden();
        $this->get(route('prices.index'))->assertForbidden();
        $this->get(route('dashboard'))->assertOk()->assertDontSeeText('Katalog')->assertDontSee(route('prices.index'))->assertDontSee(route('waste-types.index'));
        $this->get(route('waste-types.edit', $id))->assertForbidden();
        $this->postJson(route('prices.store'), [
            'bank_id' => $other->id, 'jenis_sampah_id' => $id, 'harga_per_kg' => '2500', 'berlaku_mulai' => today()->toDateString(),
        ])->assertForbidden();
        $this->postJson(route('waste-types.store'), $data)->assertCreated();
        $this->assertDatabaseCount('jenis_sampah', 2);
    }

    public function test_compost_requires_organic_material_and_tracks_output(): void
    {
        $bank = Bank::factory()->create();
        $manager = User::factory()->create();
        $manager->banks()->attach($bank);
        $organic = WasteType::factory()->create(['kategori_id' => WasteCategory::where('kode', 'organik')->sole()->id, 'bernilai_jual' => false]);
        $form = [
            'bank_id' => $bank->id, 'date' => today()->toDateString(), 'type_id' => $organic->id,
            'weight' => '5.000', 'output' => '2.500', 'destination' => 'Kebun warga', 'process' => 'kompos',
        ];
        $this->actingAs($manager)->postJson(route('processing.store'), ['process' => 'tpa'] + $form)->assertJsonValidationErrors(['type_id', 'output']);
        $this->post(route('processing.store'), $form)->assertRedirect(route('processing.index'));
        $this->get(route('processing.index'))->assertSee('Kebun warga');
        $this->get(route('reports.index'))->assertSee('2,500');
        $this->get('/transports')->assertNotFound();
    }
}
