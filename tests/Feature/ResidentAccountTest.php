<?php

namespace Tests\Feature;

use App\Models\Bank;
use App\Models\Customer;
use App\Models\Deposit;
use App\Models\SavingsEntry;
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
        $bank = Bank::factory()->create(['code' => 'KK-01', 'rw' => '007']);
        $manager = User::factory()->create();
        $manager->banks()->attach($bank);
        $form = [
            'name' => 'Warga Satu', 'address' => 'Jalan Contoh', 'phone' => '+6281234567890',
            'no_kk' => '1234567890123456', 'rt' => '001', 'jumlah_anggota_kk' => 3,
            'password' => 'password-test', 'password_confirmation' => 'password-test',
        ];
        $this->actingAs($manager)->get(route('customers.create'))->assertOk()
            ->assertSee('id="customer-rw" value="007" disabled', false);
        $this->post(route('customers.store'), $form)->assertRedirect(route('customers.index'));
        $customer = Customer::sole();
        $this->assertSame('NSB-07-01', $customer->no_induk);
        $this->assertSame($bank->id, $customer->bank_id);
        $this->assertSame('007', $customer->rw);
        $this->put(route('customers.update', $customer), ['rw' => '021', 'rt' => '002'] + $form)
            ->assertRedirect(route('customers.index'));
        $this->assertDatabaseHas('nasabah', ['id' => $customer->id, 'rw' => '007', 'rt' => '002', 'no_induk' => 'NSB-07-01']);
        $manager->banks()->attach($other = Bank::factory()->create(['rw' => '009']));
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

    public function test_only_own_manager_can_suspend_and_restore_resident_login(): void
    {
        $bank = Bank::factory()->create();
        $manager = User::factory()->create();
        $manager->banks()->attach($bank);
        $resident = User::factory()->create(['role' => 'masyarakat', 'no_hp' => '081234567890', 'password' => 'password-test']);
        $customer = Customer::factory()->for($bank)->create(['user_id' => $resident->id]);
        $url = route('customers.access', $customer);
        $login = ['email' => $resident->no_hp, 'password' => 'password-test'];
        $this->actingAs(User::factory()->create())->patch($url, ['active' => 0])->assertForbidden();
        $this->actingAs($manager)->get(route('customers.index'))->assertSee(route('customers.edit', $customer))->assertDontSee('Nonaktifkan akun');
        $this->get(route('customers.edit', $customer))->assertSee('Nonaktifkan akun');
        $this->patch($url, ['active' => 0])->assertRedirect();
        $this->get(route('customers.index'))->assertSee('Akun nonaktif')->assertDontSee('Aktifkan kembali');
        $this->get(route('customers.edit', $customer))->assertSee('Aktifkan kembali');
        $this->actingAs($resident->fresh())->get(route('dashboard'))->assertForbidden();
        auth()->logout();
        $this->post(route('login.store'), ['password' => 'salah-12345'] + $login)
            ->assertSessionHasErrors(['email' => 'Identitas atau kata sandi tidak sesuai.']);
        $this->from(route('login'))->followingRedirects()->post(route('login.store'), $login)->assertSee('Akun Anda sudah tidak aktif.')
            ->assertSee('Silakan kunjungi bank sampah tempat Anda mendaftar')->assertDontSee('Periksa kembali isian berikut.');
        $this->assertGuest();
        $this->actingAs($manager)->patch($url, ['active' => 1])->assertRedirect();
        auth()->logout();
        $this->post(route('login.store'), $login)->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($resident);
        $this->assertSame($customer->no_induk, $customer->fresh()->no_induk);
    }

    public function test_customer_numbers_follow_rw_and_skip_existing_numbers(): void
    {
        $bank = Bank::factory()->create(['rw' => '1']);
        $other = Bank::factory()->create(['rw' => '001']);
        Customer::factory()->for($bank)->create(['no_induk' => 'B09-002']);
        $this->assertSame('NSB-01-01', $bank->nextCustomerNumber());
        Customer::factory()->for($other)->create(['no_induk' => 'NSB-01-01']);
        $this->assertSame('NSB-01-02', $bank->nextCustomerNumber());
        $other->update(['rw' => '12']);
        $this->assertSame('NSB-12-01', $other->nextCustomerNumber());
    }

    public function test_registration_uses_bank_rw_when_a_different_rw_is_submitted(): void
    {
        $bank = Bank::factory()->create(['rw' => null]);
        $manager = User::factory()->create();
        $manager->banks()->attach($bank);
        $form = [
            'name' => 'Warga Baru', 'address' => 'Jalan Contoh', 'phone' => '081234567899',
            'no_kk' => '1234567890123457', 'rt' => '001', 'rw' => '099', 'jumlah_anggota_kk' => 3,
            'password' => 'password-test', 'password_confirmation' => 'password-test',
        ];

        $this->actingAs($manager)->get(route('customers.create'))->assertOk()
            ->assertSee('Ubah profil bank')->assertSee(route('banks.edit', $bank));
        $this->postJson(route('customers.store'), $form)->assertJsonValidationErrors('rw');
        $this->assertDatabaseCount('nasabah', 0);
        $this->assertDatabaseCount('users', 1);

        $bank->update(['rw' => '003']);
        $this->post(route('customers.store'), $form)->assertRedirect(route('customers.index'));
        $this->assertSame('003', Customer::sole()->rw);
    }

    public function test_cross_bank_savings_are_isolated_and_withdrawal_is_idempotent(): void
    {
        $this->freezeTime();
        $bank = Bank::factory()->create(['name' => 'Bank A']);
        $other = Bank::factory()->create(['name' => 'Bank B']);
        $manager = User::factory()->create();
        $manager->banks()->attach($other);
        $homeManager = User::factory()->create();
        $homeManager->banks()->attach($bank);
        $resident = User::factory()->create(['role' => 'masyarakat']);
        $customer = Customer::factory()->for($bank)->create(['user_id' => $resident->id, 'name' => 'Nasabah Lintas Bank']);
        $type = WasteType::factory()->create();
        app(EffectiveWastePrice::class)->add($other, $type, today()->toDateString(), '3000.00');
        $this->actingAs($manager)->get(route('deposits.create'))->assertOk()
            ->assertSeeText('Bank penerima · Bank B')->assertSee('name="bank_id" value="'.$other->id.'"', false);
        $this->postJson(route('customers.lookup'), ['number' => $customer->no_induk, 'phone' => $customer->phone])
            ->assertOk()->assertJsonPath('id', $customer->id);
        $selection = $this->postJson(route('customers.search'), ['name' => $customer->name])
            ->assertOk()->assertJsonPath('0.bank', 'Bank A')->assertJsonPath('0.id', $customer->id)->json('0');
        $account = ['bank_id' => $other->id, 'customer_id' => $customer->id];
        $deposit = $account + [
            'customer_token' => $selection['token'],
            'deposited_at' => today()->toDateString(), 'metode_pembayaran' => 'tabungan',
            'request_key' => (string) Str::uuid(),
            'items' => [['waste_type_id' => $type->id, 'weight_kg' => '2.000']],
        ];
        $this->postJson(route('deposits.store'), $deposit)->assertJsonValidationErrors('sorted');
        $this->post(route('deposits.store'), ['sorted' => true] + $deposit)
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('setoran_sampah', ['nasabah_id' => $customer->id, 'bank_sampah_id' => $other->id]);
        $this->assertDatabaseHas('mutasi_tabungan', ['saldo' => 6000, 'bank_sampah_id' => $other->id, 'nasabah_id' => $customer->id]);
        $this->get(route('deposits.show', Deposit::sole()))->assertOk()
            ->assertSeeText('Setoran masuk ke tabungan di Bank B. Pencairan dilakukan di bank tersebut.');
        $withdrawal = $account + ['amount' => '1500.25', 'request_key' => (string) Str::uuid()];
        $this->postJson(route('savings.withdraw'), ['bank_id' => $bank->id] + $withdrawal)->assertForbidden();
        $this->actingAs($homeManager)->postJson(route('savings.withdraw'), ['bank_id' => $bank->id] + $withdrawal)
            ->assertJsonValidationErrors('amount');
        $this->get(route('savings.index'))->assertOk()->assertDontSeeText($customer->name);
        $this->actingAs($manager)->get(route('savings.index'))->assertOk()
            ->assertSeeText($customer->name)->assertDontSeeText('Saldo tersedia');
        $this->get(route('savings.index', ['customer_id' => $customer->id]))->assertOk()->assertSee('max="6000.00"', false);
        $this->post(route('savings.withdraw'), $withdrawal)->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('savings.withdraw'), $withdrawal)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('mutasi_tabungan', 2);
        $this->assertDatabaseHas('mutasi_tabungan', [
            'saldo' => 4499.75, 'debit' => 1500.25, 'bank_sampah_id' => $other->id, 'nasabah_id' => $customer->id,
        ]);
        $this->postJson(route('savings.withdraw'), ['amount' => '4500', 'request_key' => (string) Str::uuid()] + $account)->assertJsonValidationErrors('amount');
        $foreign = Customer::factory()->for($other)->create(['name' => 'Warga Rahasia']);
        $this->post(route('deposits.store'), [
            'sorted' => true, 'customer_id' => $foreign->id, 'customer_token' => null, 'request_key' => (string) Str::uuid(),
        ] + $deposit)->assertRedirect();
        $this->actingAs($resident)->get(route('dashboard'))->assertOk()->assertSee('Bank B')->assertSee('6.000,00')->assertDontSee('Warga Rahasia');
        $this->get(route('deposits.show', Deposit::latest('id')->first()))->assertForbidden();
        $this->get(route('savings.index'))->assertOk()->assertSee('4.499,75')->assertDontSee('Warga Rahasia')
            ->assertSeeInOrder(['>Kredit</th>', '>Debit</th>', '>Saldo</th>', '>Penarikan</th>'], false)
            ->assertSeeText('Tunjukkan nomor induk '.$customer->no_induk.' kepada pengelola Bank B saat mencairkan saldo.')
            ->assertSeeText('Penarikan tercatat')->assertSeeText($manager->name)->assertSeeText(now()->format('d/m/Y H:i'));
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
            $this->assertStringContainsString('Total Nilai Setoran (Rp)', $sheet);
            $zip->close();
        } finally {
            unlink($file);
        }

        $lastMonth = today()->subMonthNoOverflow()->startOfMonth();
        app(EffectiveWastePrice::class)->add($bank, $type, $lastMonth->toDateString(), '1250.00');
        $this->actingAs($homeManager)->post(route('deposits.store'), [
            'sorted' => true, 'bank_id' => $bank->id, 'deposited_at' => $lastMonth->toDateString(),
            'customer_token' => null, 'request_key' => (string) Str::uuid(),
        ] + $deposit)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('mutasi_tabungan', [
            'nasabah_id' => $customer->id, 'bank_sampah_id' => $bank->id, 'saldo' => 2500,
        ]);
        SavingsEntry::factory()->create([
            'nasabah_id' => $customer->id, 'bank_sampah_id' => $bank->id, 'status' => 'gagal', 'saldo' => 9999,
        ]);

        $this->actingAs($manager)->postJson(route('savings.withdraw'), [
            'amount' => '5000', 'request_key' => (string) Str::uuid(),
        ] + $account)->assertJsonValidationErrors('amount');
        $this->actingAs($resident)->get(route('savings.index'))->assertOk()
            ->assertSeeText('Rincian saldo per bank')->assertDontSeeText('Total saldo keseluruhan')->assertDontSee('6.999,75')
            ->assertSee('4.499,75')->assertSee('2.500,00')->assertDontSee('9.999,00');
        $this->get(route('savings.index', ['bank_id' => $other->id]))->assertOk()
            ->assertDontSee('6.999,75')->assertSee('4.499,75')->assertDontSee('2.500,00');

        $report = $this->get(route('reports.index'))->assertOk()->assertSee('Laporan Saya')
            ->assertSee('Semua Bank Penerima')->assertSee('Jumlah Transaksi')->assertSee('Total Berat (kg)')
            ->assertSee('Dibayar Tunai (Rp)')->assertSee('Masuk Tabungan (Rp)')->assertSee('Total Nilai Setoran (Rp)');
        $this->assertEqualsCanonicalizing([$bank->id, $other->id], $report->viewData('banks')->modelKeys());
        $this->get(route('reports.index', ['bank_id' => $bank->id, 'month' => $lastMonth->format('Y-m')]))
            ->assertOk()->assertSee('Rp 2.500,00')->assertDontSee('Rp 6.000,00');
        $this->assertDatabaseHas('nasabah', ['id' => $customer->id, 'bank_sampah_id' => $bank->id]);
    }

    public function test_passbook_displays_balances_and_actions_for_the_current_role(): void
    {
        $bank = Bank::factory()->create(['name' => 'Bank Pendaftaran']);
        $otherBank = Bank::factory()->create(['name' => 'Bank Penerima Lain']);
        $manager = User::factory()->create();
        $manager->banks()->attach($bank);
        $resident = User::factory()->create(['role' => 'masyarakat']);
        $customer = Customer::factory()->for($bank)->create(['user_id' => $resident->id, 'name' => 'Warga Contoh']);
        SavingsEntry::factory()->create(['nasabah_id' => $customer->id, 'bank_sampah_id' => $bank->id, 'saldo' => 2500]);
        SavingsEntry::factory()->create(['nasabah_id' => $customer->id, 'bank_sampah_id' => $otherBank->id, 'saldo' => 1250]);

        $this->actingAs($resident)->get(route('savings.index'))->assertOk()
            ->assertSeeText('Rincian saldo per bank')->assertDontSeeText('Total saldo keseluruhan')->assertDontSeeText('Rp 3.750,00')
            ->assertSeeText('Bank Pendaftaran')->assertSeeText('Bank Penerima Lain')
            ->assertSeeText('Unduh buku PDF')->assertSeeText('Cara mencairkan saldo')
            ->assertSeeText('Riwayat mutasi')->assertDontSeeText('Catat pencairan');
        $this->actingAs($manager)->get(route('savings.index'))->assertOk()
            ->assertSeeTextInOrder(['Buku tabungan nasabah', 'Unduh buku PDF', 'Riwayat mutasi', 'Warga Contoh'])
            ->assertDontSeeText('Saldo tersedia')->assertDontSeeText('Catat pencairan')
            ->assertSee('list="passbook-names"', false)->assertSeeText('Semua RT');
        $this->get(route('savings.index', ['search' => 'warga contoh']))->assertOk()
            ->assertDontSeeText('Buku tabungan nasabah')
            ->assertSeeText('Saldo tersedia')
            ->assertSeeText('Bank Pendaftaran')->assertSeeText('Rp 2.500,00')
            ->assertSeeText('Catat pencairan')->assertSee('max="2500.00"', false)
            ->assertDontSeeText('Bank Penerima Lain')->assertDontSeeText('Total saldo keseluruhan');
    }

    public function test_manager_can_filter_and_download_passbooks_by_name_and_rt_within_the_receiving_bank(): void
    {
        $bank = Bank::factory()->create(['name' => 'Bank Penerima']);
        $other = Bank::factory()->create(['name' => 'Bank Luar']);
        $manager = User::factory()->create();
        $manager->banks()->attach($bank);
        $first = Customer::factory()->for($bank)->create(['name' => 'Ayu Sari', 'rt' => '004']);
        $visitor = Customer::factory()->for($other)->create(['name' => 'Ayu Sari', 'rt' => '5']);
        $outsider = Customer::factory()->for($other)->create(['name' => 'Data Luar', 'rt' => '6']);
        foreach ([$first, $visitor] as $customer) {
            SavingsEntry::factory()->create(['bank_sampah_id' => $bank->id, 'nasabah_id' => $customer->id]);
        }
        SavingsEntry::factory()->create(['bank_sampah_id' => $other->id, 'nasabah_id' => $outsider->id]);
        SavingsEntry::factory()->create(['bank_sampah_id' => $other->id, 'nasabah_id' => $first->id]);

        $this->actingAs($manager)->get(route('savings.index', ['search' => 'ayu']))->assertOk()
            ->assertSee($first->no_induk)->assertSee($visitor->no_induk)->assertDontSee('Data Luar')
            ->assertDontSeeText('Saldo tersedia')->assertDontSeeText('Catat pencairan');
        $this->get(route('savings.index', ['rt' => '4']))->assertOk()
            ->assertSee(route('savings.pdf', ['rt' => '4']))->assertDontSeeText('Saldo tersedia')
            ->assertDontSee(route('savings.index', ['customer_id' => $visitor->id, 'bank_id' => $bank->id]));
        $this->get(route('savings.index', ['search' => 'ayu', 'rt' => '005']))->assertOk()
            ->assertSeeText('Saldo tersedia')->assertSeeText('Catat pencairan')->assertSeeText($visitor->no_induk);
        $this->get(route('savings.index', ['search' => $first->name.' · '.$first->no_induk]))->assertOk()
            ->assertSeeText('Saldo tersedia')->assertSeeText($first->no_induk)->assertDontSeeText('Bank Luar');

        $general = $this->get(route('savings.pdf'))->assertOk()->assertDownload('tabungan-umum.pdf')->getContent();
        $this->assertStringContainsString('/Count 2 ', $general);
        $this->assertStringContainsString(bin2hex($first->no_induk), $general);
        $this->assertStringContainsString(bin2hex($visitor->no_induk), $general);
        $this->assertStringNotContainsString(bin2hex($outsider->no_induk), $general);
        $this->assertStringNotContainsString(bin2hex($other->name), $general);
        $filtered = $this->get(route('savings.pdf', ['rt' => '04']))->assertOk()->assertDownload()->getContent();
        $this->assertStringContainsString(bin2hex($first->no_induk), $filtered);
        $this->assertStringNotContainsString(bin2hex($visitor->no_induk), $filtered);
        $this->get(route('savings.pdf', ['customer_id' => $outsider->id]))->assertForbidden();
        $this->get(route('savings.pdf', ['bank_id' => $other->id]))->assertForbidden();
        $this->get(route('savings.index', ['search' => 'Kosong']))->assertOk()->assertSeeText('Belum ada mutasi tabungan.')
            ->assertDontSeeText('Unduh buku PDF');
    }

    public function test_manager_passbook_shows_outstanding_balances_and_monthly_flows_for_all_managed_accounts(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 20));
        $bank = Bank::factory()->create();
        $otherBank = Bank::factory()->create();
        $manager = User::factory()->create();
        $manager->banks()->attach($bank);
        $customer = Customer::factory()->for($bank)->create();
        $visitor = Customer::factory()->for($otherBank)->create();
        $account = ['nasabah_id' => $customer->id, 'bank_sampah_id' => $bank->id];
        SavingsEntry::factory()->create($account + [
            'tanggal' => '2026-11-30 23:59:59', 'kredit' => 10000, 'saldo' => 10000,
        ]);
        SavingsEntry::factory()->create($account + [
            'tanggal' => '2026-12-01 00:00:00', 'kredit' => 1500.75, 'saldo' => 11500.75,
        ]);
        SavingsEntry::factory()->create($account + [
            'jenis_mutasi' => 'pencairan', 'kredit' => 0, 'debit' => 2000.25, 'saldo' => 9500.50,
        ]);
        SavingsEntry::factory()->create($account + ['status' => 'gagal', 'saldo' => 99999]);
        SavingsEntry::factory()->create([
            'nasabah_id' => $visitor->id, 'bank_sampah_id' => $bank->id, 'kredit' => 3000, 'saldo' => 3000,
        ]);
        SavingsEntry::factory()->create([
            'nasabah_id' => $customer->id, 'bank_sampah_id' => $otherBank->id, 'kredit' => 9000, 'saldo' => 9000,
        ]);

        $response = $this->actingAs($manager)->get(route('savings.index', ['customer_id' => $customer->id]));

        $response->assertOk()->assertSeeTextInOrder([
            'Saldo tabungan warga', 'Rp 12.500,50', 'Total yang belum dicairkan',
            'Dana masuk bulan ini', 'Rp 4.500,75', 'Desember 2026',
            'Dana keluar bulan ini', 'Rp 2.000,25', 'Saldo tersedia', 'Rp 9.500,50',
        ])->assertDontSeeText('Rp 9.000,00')->assertDontSeeText('Rp 3.000,00');
    }

    public function test_manager_passbook_shows_zero_totals_without_transactions(): void
    {
        $manager = User::factory()->create();
        $manager->banks()->attach(Bank::factory()->create());

        $this->actingAs($manager)->get(route('savings.index'))->assertOk()->assertSeeTextInOrder([
            'Saldo tabungan warga', 'Rp 0,00', 'Dana masuk bulan ini', 'Rp 0,00', 'Dana keluar bulan ini', 'Rp 0,00',
            'Nama nasabah', 'Semua RT', 'Tampilkan', 'Belum ada mutasi tabungan.',
        ]);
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
        $overview = $this->actingAs($kelurahan)->get(route('dashboard'))->assertOk()
            ->assertSeeInOrder(['Ringkasan setoran', 'Setoran per bank', 'Berat (kg)', 'Transaksi', 'Komposisi sampah', 'Sampah diterima'])
            ->assertSee('Lihat setoran '.$bank->name.' · 1 kg · 1 transaksi')
            ->assertSee('Lihat setoran '.$other->name.' · 1 kg · 1 transaksi')
            ->assertSee('conic-gradient', false)
            ->viewData('rows');
        $this->assertEquals(1250, $overview->sum('cash'));
        $this->assertEquals(5000, $overview->sum('saved'));
        $filtered = $this->get(route('dashboard', ['bank_id' => $other->id]))->assertOk()
            ->assertSee('Lihat setoran '.$other->name.' · 1 kg · 1 transaksi')
            ->assertDontSee('Lihat setoran '.$bank->name.' ·')
            ->assertSee(route('deposits.index', ['bank_id' => $other->id, 'month' => today()->format('Y-m')]))
            ->viewData('rows');
        $this->assertCount(1, $filtered);
        $this->assertEquals(0, $filtered->sum('cash'));
        $this->assertEquals(5000, $filtered->sum('saved'));
        $this->get(route('dashboard', ['month' => today()->subMonthNoOverflow()->format('Y-m')]))->assertOk()
            ->assertSee('Belum ada setoran selesai')
            ->assertDontSee('class="bank-column"', false)
            ->assertDontSee('conic-gradient', false);
        $this->get(route('reports.excel', ['bank_id' => $other->id]))->assertOk()->assertDownload();
        $this->postJson(route('savings.withdraw'))->assertForbidden();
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

    public function test_only_residue_can_be_recorded_and_sales_are_unavailable(): void
    {
        $bank = Bank::factory()->create();
        $manager = User::factory()->create();
        $manager->banks()->attach($bank);
        $organic = WasteType::factory()->create(['kategori_id' => WasteCategory::where('kode', 'organik')->sole()->id, 'bernilai_jual' => false]);
        $form = [
            'bank_id' => $bank->id, 'date' => today()->toDateString(), 'type_id' => $organic->id,
            'weight' => '5.000', 'output' => '2.500', 'destination' => 'Kebun warga', 'process' => 'kompos',
        ];
        $this->actingAs($manager)->get(route('processing.index'))->assertOk()
            ->assertSeeText('Catat pembuangan residu')->assertSeeText('Jenis sampah · Residu')
            ->assertDontSee('name="type_id"', false)
            ->assertDontSeeText('Hubungi Kelurahan untuk menambahkan jenis residu terlebih dahulu.');
        $this->postJson(route('processing.store'), $form)->assertJsonValidationErrors(['type_id', 'output', 'process']);
        $this->assertDatabaseCount('pengolahan_sampah', 0);
        $this->post(route('processing.store'), [
            'bank_id' => $bank->id, 'date' => today()->toDateString(),
            'weight' => '2.250', 'destination' => 'TPA Uji Tanpa Katalog',
        ])->assertRedirect(route('processing.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pengolahan_sampah', [
            'bank_sampah_id' => $bank->id, 'jenis_sampah_id' => null, 'proses' => 'tpa',
            'berat_kg' => 2.25, 'tujuan' => 'TPA Uji Tanpa Katalog',
        ]);
        $this->get(route('processing.index'))->assertOk()->assertSeeText('TPA Uji Tanpa Katalog');
        $this->get(route('waste-types.create', ['category' => 'residu']))->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'kelurahan']))->get(route('waste-types.create', ['category' => 'residu']))->assertOk()
            ->assertViewHas('type', fn (WasteType $type) => $type->category === 'residu');
        $this->actingAs($manager)->get(route('dashboard'))->assertOk()->assertSee('Residu ke TPA')->assertDontSee('Penjualan ke Unit')->assertDontSee('Kompos');
        $this->get('/sales')->assertNotFound();
        $this->postJson('/sales', [])->assertNotFound();
        $this->get('/transports')->assertNotFound();
    }
}
