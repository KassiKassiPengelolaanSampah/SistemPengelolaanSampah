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
use App\Services\BookB;
use App\Services\EffectiveWastePrice;
use App\Services\RecordDeposit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class WasteBankTest extends TestCase
{
    use RefreshDatabase;

    private Bank $bankA;

    private Bank $bankB;

    private User $manager;

    private User $kelurahan;

    private Customer $customerA;

    private Customer $customerB;

    private WasteType $plastic;

    private WasteType $organic;

    private WasteType $residue;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 9));
        $this->bankA = Bank::factory()->create(['name' => 'Bank A', 'rw' => '001']);
        $this->bankB = Bank::factory()->create(['name' => 'Bank B Rahasia']);
        $this->manager = User::factory()->create(['role' => 'pengelola']);
        $this->manager->banks()->attach($this->bankA);
        $this->kelurahan = User::factory()->create(['role' => 'kelurahan']);
        $this->customerA = Customer::factory()->for($this->bankA)->create(['name' => 'Nasabah A']);
        $this->customerB = Customer::factory()->for($this->bankB)->create(['name' => 'Nasabah B Rahasia']);
        $this->plastic = WasteType::factory()->create(['name' => 'Botol PET', 'kategori_id' => WasteCategory::where('kode', 'plastik')->sole()->id]);
        $this->organic = WasteType::factory()->create(['kategori_id' => WasteCategory::where('kode', 'organik')->sole()->id, 'bernilai_jual' => false]);
        $this->residue = WasteType::factory()->create(['kategori_id' => WasteCategory::where('kode', 'residu')->sole()->id, 'bernilai_jual' => false]);
        foreach ([$this->bankA, $this->bankB] as $bank) {
            app(EffectiveWastePrice::class)->add($bank, $this->plastic, '2026-01-01', '3000.00');
        }
    }

    private function payload(): array
    {
        return [
            'bank_id' => $this->bankA->id,
            'customer_id' => $this->customerA->id,
            'deposited_at' => '2026-12-01',
            'metode_pembayaran' => 'tunai',
            'sorted' => true, 'request_key' => (string) Str::uuid(),
            'items' => [
                ['waste_type_id' => $this->plastic->id, 'weight_kg' => '1.250'],
                ['waste_type_id' => $this->organic->id, 'weight_kg' => '2.000'],
                ['waste_type_id' => $this->residue->id, 'weight_kg' => '0.500'],
            ],
        ];
    }

    private function depositForBankB(): Deposit
    {
        $managerB = User::factory()->create(['role' => 'pengelola']);
        $managerB->banks()->attach($this->bankB);

        return app(RecordDeposit::class)->handle($managerB, array_replace($this->payload(), ['bank_id' => $this->bankB->id, 'customer_id' => $this->customerB->id]));
    }

    public function test_manager_records_multiple_categories_with_server_calculated_prices(): void
    {
        $data = $this->payload();
        $data['total_amount'] = '1.00';
        $data['recorded_by'] = $this->kelurahan->id;
        $this->actingAs($this->manager)->post(route('deposits.store'), $data)->assertRedirect();
        $deposit = Deposit::sole();
        $this->assertSame('3.750', $deposit->total_weight);
        $this->assertSame('3750.00', $deposit->total_amount);
        $this->assertSame($this->manager->id, $deposit->recorded_by);
        $this->assertCount(3, $deposit->allItems());
        $this->assertSame('3000.00', $deposit->items[0]->price_per_kg);
        $this->assertCount(2, $deposit->nonValueItems);
        $this->get(route('deposits.show', $deposit))->assertOk()->assertSee('Bank A')->assertSee('3.750,00');
    }

    public function test_manual_deposit_stores_names_without_registering_types(): void
    {
        $data = $this->payload();
        unset($data['bank_id']);
        $data['items'] = [
            ['category_id' => $this->plastic->kategori_id, 'item_name' => 'Kresek', 'weight_kg' => '1.250', 'price_per_kg' => '4000'],
            ['category_id' => $this->plastic->kategori_id, 'item_name' => 'Botol PET', 'weight_kg' => '2', 'price_per_kg' => '4000'],
            ['category_id' => $this->residue->kategori_id, 'item_name' => 'Sisa', 'weight_kg' => '1', 'price_per_kg' => '0'],
        ];
        $this->actingAs($this->manager)->post(route('deposits.store'), $data)->assertSessionHasNoErrors();
        $deposit = Deposit::sole();
        $this->assertSame('13000.00', $deposit->total_amount);
        $rows = app(BookB::class)->query($this->manager, '2026-12', $this->bankA->id, null)->get();
        $this->get(route('book-b.index', ['month' => '2026-12', 'search' => 'oToL']))
            ->assertOk()->assertSee('Botol PET')->assertDontSee('Kresek')->assertSee('data-book-search');
        $this->get(route('reports.index'))->assertSee('Unduh Excel')->assertDontSee('Unduh CSV');
        $this->get(route('deposits.index'))->assertDontSee('>Reset</a>', false);
        $this->get(route('deposits.index', ['month' => '2026-12']))->assertSee('>Reset</a>', false);
        $this->assertEqualsCanonicalizing(['Kresek', 'Botol PET'], $rows->pluck('item_name')->all());
        $this->assertSame('4000.00', $deposit->items->firstWhere('item_name', 'Botol PET')->price_per_kg);
        $this->assertCount(1, $deposit->nonValueItems);
        $this->assertDatabaseMissing('jenis_sampah', ['nama_jenis' => 'Kresek']);
        $this->assertDatabaseMissing('jenis_sampah', ['nama_jenis' => 'Sisa']);
        $this->assertNull($deposit->items->firstWhere('item_name', 'Botol PET')->jenis_sampah_id);
        $this->assertSame('Sisa', $deposit->nonValueItems->sole()->item_name);
        $form = $this->get(route('deposits.create'))->assertOk()
            ->assertDontSee('Tambah jenis sampah')->assertDontSee('Daftarkan jenis baru')
            ->assertSee('data-item-suggestion', false)->assertSeeText('Gunakan saran')->assertSeeText('Tetap pakai input saya');
        $this->assertContains('botol', $form->viewData('commonNames')['plastik']);
        $this->assertEqualsCanonicalizing(['Kresek', 'Botol PET'], $form->viewData('itemNames')['plastik']);
        $this->assertSame(['Sisa'], $form->viewData('itemNames')['residu']);
        $data['items'][0]['price_per_kg'] = '5000';
        $this->postJson(route('deposits.store'), $data)->assertJsonValidationErrors('request_key');
    }

    public function test_manager_lists_and_dashboard_do_not_disclose_other_banks(): void
    {
        $this->depositForBankB();
        app(RecordDeposit::class)->handle($this->manager, $this->payload());
        $this->actingAs($this->manager);
        foreach (['dashboard', 'banks.index', 'customers.index', 'customers.create', 'deposits.create', 'deposits.index', 'reports.index', 'book-b.index', 'savings.index', 'processing.index'] as $route) {
            $this->get(route($route))->assertOk()->assertDontSee('<select name="bank_id"', false)->assertDontSee('Bank B Rahasia')->assertDontSee('Nasabah B Rahasia');
        }
        $this->get(route('deposits.create'))->assertOk()->assertSee('Nasabah A')->assertDontSee('Nasabah B Rahasia');
    }

    public function test_customer_list_combines_area_and_registration_bank_filters(): void
    {
        $this->customerA->update(['name' => 'Warga Sukapura Satu', 'rw' => '001', 'rt' => '004']);
        $this->customerB->update(['name' => 'Warga Sukapura Bank Lain', 'rw' => '1', 'rt' => '4']);
        $sameArea = Customer::factory()->for($this->bankA)->create(['name' => 'Warga Sukapura Dua', 'rw' => '1', 'rt' => '4']);
        Customer::factory()->for($this->bankA)->create(['name' => 'Warga Sukapura RT Lain', 'rw' => '1', 'rt' => '5']);
        Customer::factory()->for($this->bankA)->create(['name' => 'Warga Sukapura RW Lain', 'rw' => '2', 'rt' => '4']);
        Customer::factory()->for($this->bankA)->create(['name' => 'Nama Berbeda', 'rw' => '1', 'rt' => '4']);

        $filters = ['search' => 'Sukapura', 'rw' => '01', 'rt' => '4', 'bank_id' => $this->bankA->id];
        $listing = $this->actingAs($this->kelurahan)->get(route('customers.index', $filters))
            ->assertOk()->assertSeeInOrder(['name="rw"', 'name="rt"', 'name="bank_id"'], false)
            ->assertSeeText('Reset filter')->assertDontSeeText('Aksi')
            ->assertDontSee(route('customers.edit', $this->customerA));
        $this->assertEqualsCanonicalizing([$this->customerA->id, $sameArea->id], $listing->viewData('customers')->modelKeys());
        $this->assertSame([1, 2], $listing->viewData('areaOptions')['rw']->all());
        $this->assertSame([4, 5], $listing->viewData('areaOptions')['rt']->all());
        $this->get(route('customers.index', ['rw' => '3']))
            ->assertOk()->assertSee('colspan="4"', false)->assertSeeText('Belum ada nasabah yang sesuai.');

        $this->actingAs($this->manager)->get(route('customers.index', $filters))
            ->assertOk()->assertSee(route('customers.edit', $this->customerA))->assertSeeText('Aksi')
            ->assertDontSeeText('Warga Sukapura Bank Lain');
        $this->getJson(route('customers.index', ['bank_id' => $this->bankB->id]))->assertForbidden();
        $this->getJson(route('customers.index', ['rt' => 'tidak-valid']))->assertJsonValidationErrors('rt');
    }

    public function test_manager_changes_bank_login_from_bank_profile(): void
    {
        $other = User::factory()->create(['role' => 'pengelola']);
        $other->banks()->attach($this->bankA);
        $this->actingAs($this->manager)->get(route('banks.index'))->assertOk()
            ->assertDontSee('Lihat Detail')->assertDontSee('Akun bank');
        $this->get(route('banks.edit', $this->bankA))->assertOk()
            ->assertSee('Akun bank')->assertSee($this->manager->email)->assertDontSee('Profil saya');
        $this->put(route('banks.update', $this->bankA), [
            'name' => 'Bank Baru', 'address' => 'Alamat Baru',
            'id' => $other->id, 'role' => 'kelurahan', 'email' => 'bank@example.test',
            'current_password' => 'password', 'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])->assertSessionHasNoErrors()->assertRedirect(route('banks.index'));
        $this->assertSame('Bank Baru', $this->bankA->refresh()->name);
        $this->assertSame($other->password, $other->fresh()->password);
        $this->assertSame('pengelola', $this->manager->refresh()->role);
        $this->post(route('logout'));
        $this->post(route('login.store'), ['email' => 'bank@example.test', 'password' => 'password-baru-123'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->manager);
    }

    public function test_bank_account_requires_assignment_and_current_password(): void
    {
        $url = route('banks.update', $this->bankA);
        $data = ['name' => 'Bank Baru', 'address' => 'Alamat Baru'];
        $this->actingAs($this->manager)->put($url, $data + [
            'email' => $this->kelurahan->email, 'current_password' => 'wrong', 'password' => 'short',
        ])->assertSessionHasErrors(['email', 'current_password', 'password']);
        $this->put($url, $data + ['email' => 'baru@example.test'])->assertSessionHasErrors('current_password');
        $this->assertSame('Bank A', $this->bankA->fresh()->name);
        $hash = $this->manager->password;
        $this->put($url, $data + ['email' => $this->manager->email, 'current_password' => '', 'password' => ''])
            ->assertSessionHasNoErrors();
        $this->assertSame('Bank Baru', $this->bankA->fresh()->name);
        $this->put($url, $data + ['email' => 'baru@example.test', 'current_password' => 'password', 'password' => ''])
            ->assertSessionHasNoErrors();
        $this->assertSame('baru@example.test', $this->manager->refresh()->email);
        $this->assertSame($hash, $this->manager->password);
        $this->manager->banks()->detach();
        $this->put($url, $data)->assertForbidden();
    }

    public function test_managers_see_their_bank_profile_and_kelurahan_sees_the_directory(): void
    {
        $this->bankA->update(['rw' => '003', 'no_telepon' => '081234567890']);
        $this->actingAs($this->manager)->get(route('banks.index'))->assertOk()
            ->assertViewIs('banks.profile')->assertSee('Profil bank')->assertSee('Bank A')
            ->assertSee('003')->assertSee('081234567890')->assertSee('1 orang')
            ->assertSee(route('banks.edit', $this->bankA))->assertDontSee('Bank B Rahasia');

        $this->actingAs($this->kelurahan)->get(route('banks.index'))->assertOk()
            ->assertViewIs('banks.index')->assertSee('Bank A')->assertSee('Bank B Rahasia')
            ->assertSee('Lihat Detail')->assertSee(route('banks.show', $this->bankA))->assertSee(route('banks.show', $this->bankB));
    }

    public function test_bank_detail_is_read_only_and_checks_assignments_before_loading_any_tab(): void
    {
        $url = route('banks.show', $this->bankA);
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => 'masyarakat']))->get($url)->assertForbidden();
        $this->actingAs($this->manager)->get($url)->assertOk();
        $this->get(route('banks.show', [$this->bankB, 'tab' => 'savings']))->assertForbidden();
        $this->actingAs($this->kelurahan)->get($url)->assertOk()
            ->assertDontSee(route('banks.edit', $this->bankA))->assertDontSee('Lihat lokasi di peta')
            ->assertSee('Belum ada setoran selesai');
        $this->get(route('banks.show', $this->bankB))->assertOk();
        $this->post(route('deposits.store'))->assertForbidden();
        $this->post(route('savings.withdraw'))->assertForbidden();
        $this->post(route('processing.store'))->assertForbidden();
        $this->getJson($url.'?date=2026-02-30')->assertJsonValidationErrors('date');
        $this->getJson($url.'?month=2026-12&year=2026')->assertJsonValidationErrors('month');
        $this->getJson($url.'?tab=invalid')->assertJsonValidationErrors('tab');
    }

    public function test_bank_detail_scopes_all_tabs_and_aggregates_valid_activity_by_period(): void
    {
        $this->depositForBankB();
        $this->customerB->update(['name' => 'Nasabah lintas bank']);
        $this->bankA->update(['rw' => '003', 'no_telepon' => '081234567890']);
        $service = app(RecordDeposit::class);
        $service->handle($this->manager, array_replace($this->payload(), ['deposited_at' => '2026-11-30']));
        $service->handle($this->manager, array_replace($this->payload(), [
            'customer_id' => $this->customerB->id, 'customer_number' => $this->customerB->no_induk,
            'customer_phone' => $this->customerB->phone,
        ]));
        Deposit::factory()->create([
            'bank_id' => $this->bankA->id, 'customer_id' => $this->customerA->id, 'recorded_by' => $this->manager->id,
            'deposited_at' => '2026-12-01', 'status' => 'pending', 'total_weight' => 99,
        ]);
        foreach ([['2026-11-30', 500, 'berhasil'], ['2026-12-01', 800, 'berhasil'], ['2026-12-02', 999, 'gagal'], ['2027-01-01', 1200, 'berhasil']] as [$date, $balance, $status]) {
            SavingsEntry::factory()->create(['nasabah_id' => $this->customerA->id, 'tanggal' => $date, 'saldo' => $balance, 'status' => $status]);
        }
        SavingsEntry::factory()->create(['nasabah_id' => $this->customerB->id, 'tanggal' => '2026-12-02', 'saldo' => 5000]);
        $this->actingAs($this->manager)->post(route('processing.store'), [
            'bank_id' => $this->bankA->id, 'date' => '2026-12-02', 'weight' => '0.500', 'destination' => 'TPA Uji',
        ])->assertSessionHasNoErrors();
        $url = route('banks.show', $this->bankA);
        $this->actingAs($this->kelurahan);
        $summary = $this->get($url.'?month=2026-12')->assertOk()->assertSee('003')->assertSee('081234567890')
            ->assertSee('Tren setoran')->assertSee('Komposisi sampah')->assertSee('Rp 3.750,00')->assertSee('Rp 800,00')
            ->assertDontSee('Bank B Rahasia')->assertViewHas('balance', 800);
        $this->assertSame(1, $summary->viewData('bank')->customers_count);
        $month = $summary->viewData('rows')->sole();
        $this->assertSame(1, $month['count']);
        $this->assertEquals(3.75, $month['weight']);
        $this->assertEquals(2, $month['organik']);
        $this->assertEquals(1.25, $month['plastik']);
        $this->assertEquals(0, $month['non_plastik']);
        $this->assertEquals(0.5, $month['residu']);
        $this->assertEquals(0.5, $month['disposed']);
        $this->assertCount(31, $summary->viewData('trend'));
        $this->assertEquals(3.75, $summary->viewData('trend')->first()['weight']);
        $day = $this->get($url.'?date=2026-11-30')->assertOk()->assertViewHas('balance', 500);
        $this->assertCount(24, $day->viewData('trend'));
        $this->assertEquals(1, $day->viewData('trend')->sum('count'));
        $year = $this->get($url.'?year=2026')->assertOk();
        $this->assertCount(12, $year->viewData('trend'));
        $this->assertEquals(7.5, $year->viewData('trend')->sum('weight'));
        $this->get($url.'?tab=customers&month=2026-12')->assertOk()->assertSee($this->customerA->name)->assertDontSee('Nasabah lintas bank');
        $this->get($url.'?tab=deposits&month=2026-12')->assertOk()->assertSee('Nasabah lintas bank')->assertDontSee('Bank B Rahasia')
            ->assertViewHas('deposits', fn ($deposits) => $deposits->total() === 1);
        $this->get($url.'?tab=book-b&date=2026-12-01')->assertOk()->assertSee('Botol PET')->assertDontSee('Bank B Rahasia');
        $this->get($url.'?tab=savings&month=2026-12')->assertOk()->assertSee('Rp 800,00')->assertDontSee('Rp 999,00')
            ->assertDontSee('Nasabah lintas bank')->assertViewHas('entries', fn ($entries) => $entries->total() === 1);
        $this->get($url.'?tab=residue&month=2026-12')->assertOk()->assertSee('TPA Uji')->assertDontSee('Simpan catatan');
        $this->get($url.'?tab=residue&month=2026-11')->assertOk()->assertDontSee('TPA Uji');
        $this->get($url.'?tab=reports&year=2026')->assertOk()->assertSee('November 2026')->assertSee('Desember 2026')
            ->assertViewHas('rows', fn ($rows) => $rows->count() === 12 && $rows->sum('count') === 2);
    }

    public function test_deposit_history_filters_customer_origin_within_the_receiving_bank(): void
    {
        $received = ['bank_id' => $this->bankA->id, 'recorded_by' => $this->manager->id];
        Deposit::factory()->create(['customer_id' => $this->customerA->id] + $received);
        Deposit::factory()->create(['customer_id' => $this->customerB->id] + $received);
        Deposit::factory()->create(['customer_id' => $this->customerA->id, 'bank_id' => $this->bankB->id]);

        $this->actingAs($this->manager)->get(route('deposits.index'))->assertOk()
            ->assertSeeText('Asal nasabah')->assertSeeText('Semua nasabah')
            ->assertSeeText('Nasabah A')->assertSeeText('Nasabah B Rahasia')
            ->assertDontSeeText('Reset');

        $this->get(route('deposits.index', ['customer_origin' => 'external']))->assertOk()
            ->assertSeeText('Nasabah B Rahasia')->assertSeeText('Asal Bank B Rahasia')
            ->assertDontSeeText('Nasabah A')->assertSeeText('Reset');

        $this->get(route('deposits.index', ['customer_origin' => 'internal']))->assertOk()
            ->assertSeeText('Nasabah A')->assertDontSeeText('Nasabah B Rahasia');
    }

    public function test_deposit_history_preserves_month_and_origin_across_pages(): void
    {
        $received = ['bank_id' => $this->bankA->id, 'customer_id' => $this->customerB->id, 'recorded_by' => $this->manager->id];
        Deposit::factory()->count(21)->create(['deposited_at' => '2026-12-01'] + $received);
        Deposit::factory()->create(['deposited_at' => '2026-11-30'] + $received);
        Deposit::factory()->create(['customer_id' => $this->customerA->id, 'deposited_at' => '2026-12-01'] + $received);
        $filters = ['month' => '2026-12', 'customer_origin' => 'external'];

        $page = $this->actingAs($this->manager)->get(route('deposits.index', $filters))->assertOk()
            ->viewData('deposits');

        $this->assertSame(21, $page->total());
        $this->get($page->nextPageUrl())->assertOk()->assertSeeText('Nasabah B Rahasia')
            ->assertDontSeeText('Nasabah A')->assertDontSeeText('30/11/2026');
    }

    public function test_deposit_history_validates_origin_only_for_managers(): void
    {
        $url = route('deposits.index', ['customer_origin' => 'unknown']);

        $this->actingAs($this->manager)->getJson($url)->assertUnprocessable()->assertJsonValidationErrors('customer_origin');
        $this->actingAs($this->kelurahan)->get($url)->assertOk()->assertDontSeeText('Asal nasabah');
    }

    public function test_direct_foreign_record_reads_and_writes_are_forbidden(): void
    {
        $depositB = $this->depositForBankB();
        $this->actingAs($this->manager);
        $this->get(route('deposits.show', $depositB))->assertForbidden();
        $this->get(route('customers.edit', $this->customerB))->assertForbidden();
        $this->put(route('customers.update', $this->customerB), ['name' => 'Serangan', 'address' => 'Alamat'])->assertForbidden();
        $this->get(route('banks.edit', $this->bankB))->assertForbidden();
        foreach (['reports.index', 'reports.excel', 'deposits.index'] as $route) {
            $this->get(route($route, ['bank_id' => $this->bankB->id]))->assertForbidden();
        }
        $this->assertSame('Nasabah B Rahasia', $this->customerB->fresh()->name);
    }

    public function test_forged_bank_ids_are_rejected_on_deposit_and_customer_creation(): void
    {
        $this->actingAs($this->manager)->postJson(route('deposits.store'), array_replace($this->payload(), ['bank_id' => $this->bankB->id, 'customer_id' => $this->customerB->id]))->assertForbidden();
        $this->postJson(route('customers.store'), ['bank_id' => $this->bankB->id, 'name' => 'Serangan', 'address' => 'Alamat'])->assertForbidden();
        $this->assertDatabaseCount('setoran_sampah', 0);
        $this->assertDatabaseCount('nasabah', 2);
    }

    public function test_name_search_distinguishes_customers_by_bank_without_exposing_contact_details(): void
    {
        $this->customerB->update(['name' => $this->customerA->name]);
        Customer::factory()->for($this->bankB)->create(['name' => 'Warga Lain']);

        $response = $this->actingAs($this->manager)->postJson(route('customers.search'), ['name' => 'SaBaH']);

        $response->assertOk()->assertJsonCount(2)
            ->assertJsonPath('0.name', 'Nasabah A')->assertJsonPath('0.bank', 'Bank A')
            ->assertJsonPath('1.name', 'Nasabah A')->assertJsonPath('1.bank', 'Bank B Rahasia')
            ->assertExactJsonStructure([['id', 'name', 'bank', 'bankId', 'token'], ['id', 'name', 'bank', 'bankId', 'token']]);
    }

    public function test_only_an_assigned_manager_can_search_for_deposit_customers(): void
    {
        $url = route('customers.search');
        $query = ['name' => 'Nasabah'];

        $this->postJson($url, $query)->assertUnauthorized();
        $this->actingAs($this->kelurahan)->postJson($url, $query)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'pengelola']))->postJson($url, $query)->assertForbidden();
        $this->actingAs($this->manager)->postJson($url, ['name' => 'N'])->assertJsonValidationErrors('name');
        $this->postJson($url, ['name' => '%%'])->assertJsonValidationErrors('name');
        $this->postJson($url, ['name' => 'Tidak Ada'])->assertOk()->assertExactJson([]);
    }

    public function test_selecting_a_name_from_another_bank_records_the_deposit_at_the_receiving_bank(): void
    {
        $this->customerB->update(['phone' => null]);
        $match = $this->actingAs($this->manager)->postJson(route('customers.search'), ['name' => 'Nasabah B'])
            ->assertOk()->assertJsonCount(1)->json('0');
        $data = $this->payload();
        unset($data['bank_id']);
        $data['customer_id'] = $match['id'];
        $data['customer_token'] = $match['token'];

        $this->post(route('deposits.store'), $data)->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('setoran_sampah', ['nasabah_id' => $this->customerB->id, 'bank_sampah_id' => $this->bankA->id]);
        $this->assertDatabaseHas('nasabah', ['id' => $this->customerB->id, 'bank_sampah_id' => $this->bankB->id]);
    }

    public function test_invalid_deposit_restores_only_the_verified_customer_selection(): void
    {
        $this->customerB->update(['name' => 'Warga <contoh>']);
        $match = $this->actingAs($this->manager)->postJson(route('customers.search'), ['name' => 'Warga'])
            ->assertOk()->json('0');
        $data = ['customer_id' => $match['id'], 'customer_token' => $match['token']];

        $this->from(route('deposits.create'))->post(route('deposits.store'), $data)->assertSessionHasErrors('items');
        $this->get(route('deposits.create'))->assertOk()->assertSee('Warga <contoh>')->assertDontSee('<contoh>', false)
            ->assertSee('Bank B Rahasia')->assertDontSee('Nomor HP terdaftar');

        $data['customer_token'] = str_repeat('0', 64);
        $this->post(route('deposits.store'), $data + $this->payload())->assertSessionHasErrors('customer_id');
        $this->get(route('deposits.create'))->assertOk()->assertDontSee('Bank B Rahasia');
        $this->assertDatabaseCount('setoran_sampah', 0);
    }

    public function test_foreign_customer_id_alone_cannot_authorize_a_cross_bank_deposit(): void
    {
        $this->manager->banks()->attach($this->bankB);
        $this->actingAs($this->manager)->postJson(route('deposits.store'), array_replace($this->payload(), ['customer_id' => $this->customerB->id]))->assertUnprocessable()->assertJsonValidationErrors('customer_id');
        $this->assertDatabaseCount('setoran_sampah', 0);
    }

    public function test_manager_can_register_and_edit_own_customer_without_moving_bank(): void
    {
        $registration = [
            'name' => 'Nasabah Baru', 'address' => 'Jalan Contoh', 'phone' => '08123456789',
            'no_kk' => '1234567890123456', 'rt' => '001', 'rw' => '002', 'jumlah_anggota_kk' => 3,
            'password' => 'password-test', 'password_confirmation' => 'password-test',
        ];
        $this->actingAs($this->manager)->post(route('customers.store'), $registration)->assertRedirect(route('customers.index'));
        $customer = Customer::where('nama', 'Nasabah Baru')->sole();
        $this->put(route('customers.update', $customer), ['name' => 'Nama Diperbarui', 'address' => 'Alamat Baru'] + $registration)->assertRedirect();
        $this->assertSame('Nama Diperbarui', $customer->fresh()->name);
        $this->putJson(route('customers.update', $customer), ['bank_id' => $this->bankB->id, 'name' => 'Pindah', 'address' => 'Alamat'])->assertForbidden();
        $this->assertSame($this->bankA->id, $customer->fresh()->bank_id);
    }

    public function test_kelurahan_reports_both_banks_and_zero_activity_banks_with_correct_month_totals(): void
    {
        $this->depositForBankB();
        app(RecordDeposit::class)->handle($this->manager, $this->payload());
        app(RecordDeposit::class)->handle($this->manager, array_replace($this->payload(), ['deposited_at' => '2026-11-30']));
        Bank::factory()->create(['name' => 'Bank Tanpa Aktivitas']);
        $response = $this->actingAs($this->kelurahan)->get(route('reports.index', ['month' => '2026-12']));
        $response->assertOk()->assertSee('Bank A')->assertSee('Bank B Rahasia')->assertSee('Bank Tanpa Aktivitas');
        $rows = $response->viewData('rows');
        $this->assertSame(2, $rows->sum('count'));
        $this->assertEquals(7.5, $rows->sum('weight'));
        $this->assertEquals(7500, $rows->sum('amount'));
        $this->assertEquals(4, $rows->sum('organik'));
        $this->assertEquals(2.5, $rows->sum('anorganik'));
        $this->assertEquals(1, $rows->sum('residu'));

        $this->get(route('dashboard', ['month' => '2026-12']))->assertOk()
            ->assertSee('Lihat setoran Bank A · 3,75 kg · 1 transaksi')
            ->assertSee('Lihat setoran Bank B Rahasia · 3,75 kg · 1 transaksi')
            ->assertSee('Lihat setoran Bank Tanpa Aktivitas · 0 kg · 0 transaksi')
            ->assertSeeTextInOrder([
                'Komposisi sampah', '7,5', 'kg diterima',
                'Organik', '4 kg', '53,3%',
                'Plastik', '2,5 kg', '33,3%',
                'Nonplastik', '0 kg', '0,0%',
                'Residu', '1 kg', '13,3%',
            ])
            ->assertDontSee('Belum terinci');
        $this->get(route('deposits.show', Deposit::first()))->assertOk();
    }

    public function test_monthly_report_summarizes_categories_above_the_period_and_export_controls(): void
    {
        $recorder = app(RecordDeposit::class);
        $recorder->handle($this->manager, $this->payload());
        $recorder->handle($this->manager, array_replace($this->payload(), ['deposited_at' => '2026-11-30']));
        $data = $this->payload();
        $data['metode_pembayaran'] = 'tabungan';
        $data['items'][] = [
            'category_id' => WasteCategory::where('kode', 'plastik')->sole()->id,
            'item_name' => 'Gelas plastik', 'price_per_kg' => '1500', 'weight_kg' => '1.000',
        ];
        $data['items'][] = [
            'category_id' => WasteCategory::where('kode', 'non_plastik')->sole()->id,
            'item_name' => 'Kardus', 'price_per_kg' => '1500', 'weight_kg' => '0.375',
        ];
        $recorder->handle($this->manager, $data);
        $this->depositForBankB();

        $response = $this->actingAs($this->manager)->get(route('reports.index', ['month' => '2026-12']))
            ->assertOk()->assertDontSee('name="bank_id"', false)
            ->assertSeeTextInOrder([
                'Desember 2026', 'Plastik', '3,500 kg', 'Nonplastik', '0,375 kg',
                'Residu', '1,000 kg', 'Organik', '4,000 kg',
                'Periode', 'Tampilkan rekap', 'Unduh Excel', 'Penerimaan sampah',
                'Kategori sampah', 'Jumlah Transaksi', 'Total Berat (kg)',
                'Dibayar Tunai (Rp)', 'Masuk Tabungan (Rp)', 'Total Nilai Setoran (Rp)',
                'Plastik', '3,500', 'Rp 3.750,00', 'Rp 5.250,00', 'Rp 9.000,00',
                'Nonplastik', '0,375', 'Rp 562,50', 'Residu', '1,000', 'Organik', '4,000',
                'Total', '8,875', 'Rp 3.750,00', 'Rp 5.812,50', 'Rp 9.562,50',
            ]);

        $categories = $response->viewData('categoryRows');
        $this->assertSame(2, $categories['plastik']['count']);
        $this->assertSame(1, $categories['non_plastik']['count']);
        $this->assertEquals(0, $categories['organik']['amount']);
        $this->assertEquals(0, $categories['residu']['amount']);
        $this->assertSame(2, $response->viewData('rows')->sum('count'));

        $dashboard = $this->get(route('dashboard', ['month' => '2026-12']))->assertOk()
            ->assertDontSee('Bank B Rahasia')
            ->assertSeeTextInOrder([
                'Aktivitas per bank', 'Bank A', 'Kategori sampah', 'Jumlah Transaksi', 'Total Berat (kg)',
                'Dibayar Tunai (Rp)', 'Masuk Tabungan (Rp)', 'Total Nilai Setoran (Rp)',
                'Plastik', '3,500', 'Nonplastik', '0,375', 'Residu', '1,000', 'Organik', '4,000',
                'Total', '8,875', 'Rp 9.562,50', 'Residu ke TPA', 'Pencairan tabungan', 'Setoran terbaru',
            ]);
        $this->assertSame($categories->all(), $dashboard->viewData('categoryRows')->all());
    }

    public function test_monthly_report_shows_zero_weight_for_each_category_in_an_empty_month(): void
    {
        app(RecordDeposit::class)->handle($this->manager, $this->payload());

        $this->actingAs($this->manager)->get(route('reports.index', ['month' => '2026-11']))
            ->assertOk()->assertSeeTextInOrder([
                'November 2026', 'Plastik', '0,000 kg', 'Nonplastik', '0,000 kg',
                'Residu', '0,000 kg', 'Organik', '0,000 kg', 'Periode',
            ])->assertSee(route('reports.excel', ['month' => '2026-11']));
    }

    public function test_excel_export_obeys_bank_scope_and_contains_category_totals(): void
    {
        app(RecordDeposit::class)->handle($this->manager, $this->payload());
        $this->depositForBankB();
        $filters = ['month' => '2026-12'];
        $this->actingAs($this->manager)->get(route('reports.index', $filters))->assertOk()
            ->assertSee(asset('images/kassi-icon.png'))
            ->assertDontSee('Halaman publik')
            ->assertSee(route('reports.excel', $filters))
            ->assertDontSee('Unduh CSV');
        $this->get('/reports/export')->assertNotFound();

        $excel = $this->get(route('reports.excel', $filters))
            ->assertOk()->assertDownload('rekap-kassi-kassi-2026-12.xlsx')->getContent();
        $sheet = $this->firstWorksheet($excel, 'Setoran');
        $this->assertStringContainsString('Bank A', $sheet);
        $this->assertStringNotContainsString('Bank B Rahasia', $sheet);
        $this->assertStringContainsString('<v>3750</v>', $sheet);
    }

    public function test_price_name_and_category_snapshots_survive_catalog_changes(): void
    {
        $deposit = app(RecordDeposit::class)->handle($this->manager, $this->payload());
        $this->actingAs($this->kelurahan)->put(route('waste-types.update', $this->plastic), ['name' => 'Nama Baru', 'kategori_id' => $this->plastic->kategori_id, 'bernilai_jual' => 1, 'is_active' => 1])->assertRedirect();
        app(EffectiveWastePrice::class)->add($this->bankA, $this->plastic, '2026-12-02', '9000.00');
        $item = $deposit->items()->where('jenis_sampah_id', $this->plastic->id)->sole();
        $this->assertSame('Botol PET', $item->item_name);
        $this->assertSame('plastik', $item->category);
        $this->assertSame('3000.00', $item->price_per_kg);
        $this->assertSame('3750.00', $deposit->fresh()->total_amount);
        $next = app(RecordDeposit::class)->handle($this->manager, array_replace($this->payload(), ['deposited_at' => '2026-12-02']));
        $this->assertSame('11250.00', $next->total_amount);
    }

    public function test_invalid_or_inactive_items_never_create_partial_deposits(): void
    {
        $this->actingAs($this->manager);
        foreach (['0', '-1', '0.0001', '100001'] as $weight) {
            $data = $this->payload();
            $data['items'][1]['weight_kg'] = $weight;
            $this->postJson(route('deposits.store'), $data)->assertUnprocessable();
        }
        $this->organic->update(['is_active' => false]);
        $this->postJson(route('deposits.store'), $this->payload())->assertUnprocessable();
        $this->assertDatabaseCount('setoran_sampah', 0);
        $this->assertDatabaseCount('detail_setoran_sampah', 0);
    }

    public function test_client_cannot_inject_item_prices_or_invalid_dates(): void
    {
        $data = $this->payload();
        $data['items'][0]['price_per_kg'] = '1.00';
        $this->actingAs($this->manager)->postJson(route('deposits.store'), $data)->assertUnprocessable();
        $this->postJson(route('deposits.store'), array_replace($this->payload(), ['deposited_at' => '2026-12-10']))->assertUnprocessable();
        $this->getJson(route('reports.index', ['month' => '2026-13']))->assertUnprocessable();
        $this->assertDatabaseCount('setoran_sampah', 0);
    }

    public function test_rounding_preserves_three_decimal_weights_and_two_decimal_money(): void
    {
        WastePrice::where('bank_sampah_id', $this->bankA->id)->where('jenis_sampah_id', $this->plastic->id)->update(['harga_per_kg' => '1.50']);
        $data = $this->payload();
        $data['items'] = [['waste_type_id' => $this->plastic->id, 'weight_kg' => '0.333']];
        $this->actingAs($this->manager)->post(route('deposits.store'), $data)->assertRedirect();
        $this->assertSame('0.333', Deposit::sole()->total_weight);
        $this->assertSame('0.50', Deposit::sole()->total_amount);
    }

    public function test_kelurahan_can_manage_assignments_and_revoked_manager_access_is_immediate(): void
    {
        $this->actingAs($this->kelurahan)->put(route('managers.update', $this->manager), ['name' => $this->manager->name, 'email' => $this->manager->email, 'bank_ids' => [$this->bankB->id], 'role' => 'kelurahan'])->assertRedirect();
        $this->assertSame('pengelola', $this->manager->fresh()->role);
        $this->actingAs($this->manager)->get(route('banks.index'))->assertOk()->assertSee('Bank B Rahasia')->assertDontSee('Bank A');
        $this->postJson(route('deposits.store'), $this->payload())->assertForbidden();
    }

    public function test_roles_cannot_write_outside_their_responsibilities(): void
    {
        $this->actingAs($this->manager);
        foreach (['banks.create', 'managers.index', 'managers.create'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
        $this->postJson(route('managers.store'), [])->assertForbidden();
        $this->postJson(route('waste-types.store'), [])->assertUnprocessable();
        $this->actingAs($this->kelurahan)->postJson(route('deposits.store'), $this->payload())->assertForbidden();
        $this->postJson(route('customers.store'), [])->assertForbidden();
    }

    public function test_master_management_and_all_forms_render_correctly(): void
    {
        $this->actingAs($this->kelurahan);
        foreach (['banks.create', 'managers.index', 'managers.create', 'waste-types.index', 'waste-types.create'] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('banks.edit', $this->bankA))->assertOk();
        $this->get(route('managers.edit', $this->manager))->assertOk();
        $this->get(route('waste-types.edit', $this->plastic))->assertOk();
        $this->post(route('banks.store'), ['name' => 'Bank Baru', 'address' => 'Alamat baru'])->assertRedirect();
        $newBank = Bank::where('nama_bank_sampah', 'Bank Baru')->sole();
        $this->post(route('managers.store'), [
            'name' => 'Pengelola Bank Baru', 'email' => 'pengelola-baru@example.test',
            'password' => 'kata-sandi-uji-123', 'password_confirmation' => 'kata-sandi-uji-123',
            'bank_ids' => [$newBank->id], 'role' => 'kelurahan',
        ])->assertRedirect(route('managers.index'));
        $newManager = User::where('email', 'pengelola-baru@example.test')->sole();
        $this->assertSame('pengelola', $newManager->role);
        $this->assertTrue($newManager->canAccessBank($newBank->id));
        $this->assertFalse($newManager->canAccessBank($this->bankA->id));
        $this->put(route('banks.update', $newBank), [
            'name' => 'Bank Baru Kelurahan', 'address' => 'Alamat baru',
        ])->assertRedirect(route('banks.index'));
        $this->postJson(route('waste-types.store'), ['name' => 'Organik mahal', 'kategori_id' => $this->organic->kategori_id, 'bernilai_jual' => 1, 'is_active' => 1])->assertUnprocessable();
        $this->actingAs($this->manager)->get(route('customers.create'))->assertOk();
        $this->get(route('customers.edit', $this->customerA))->assertOk();
    }

    public function test_bank_codes_are_generated_and_cannot_be_changed_by_staff(): void
    {
        $data = ['name' => 'Bank Baru', 'address' => 'Alamat baru'];
        $manual = ['code' => 'BS-88', 'nomor_induk' => 'BS-99'];
        $this->actingAs($this->kelurahan)->postJson(route('banks.store'), $data + $manual)
            ->assertJsonValidationErrors(['code', 'nomor_induk']);

        $code = $this->bankA->code;
        foreach ([$this->manager, $this->kelurahan] as $staff) {
            $this->actingAs($staff)->get(route('banks.edit', $this->bankA))->assertOk()
                ->assertSee('value="'.$code.'" readonly', false)->assertDontSee('name="code"', false);
            $this->putJson(route('banks.update', $this->bankA), $data + $manual)
                ->assertJsonValidationErrors(['code', 'nomor_induk']);
            $this->assertSame($code, $this->bankA->refresh()->code);
        }
    }

    public function test_kelurahan_can_create_banks_without_entering_a_code(): void
    {
        $this->actingAs($this->kelurahan);
        $this->get(route('banks.create'))->assertOk()->assertSee('value="BS-01" readonly', false);

        $this->bankA->update(['code' => 'BS-09']);
        $this->bankB->update(['code' => 'KK-99']);
        $this->get(route('banks.create'))->assertOk()->assertSee('value="BS-10" readonly', false);

        $this->post(route('banks.store'), ['name' => 'Bank Pertama', 'address' => 'Alamat pertama'])
            ->assertRedirect(route('banks.index'))->assertSessionHasNoErrors();
        $this->post(route('banks.store'), ['name' => 'Bank Kedua', 'address' => 'Alamat kedua'])
            ->assertRedirect(route('banks.index'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('bank_sampah', ['nama_bank_sampah' => 'Bank Pertama', 'nomor_induk' => 'BS-10']);
        $this->assertDatabaseHas('bank_sampah', ['nama_bank_sampah' => 'Bank Kedua', 'nomor_induk' => 'BS-11']);
    }

    public function test_bank_photo_can_be_uploaded_replaced_and_removed_by_authorized_staff(): void
    {
        $disk = Storage::fake('local');
        $photo = new UploadedFile(public_path('images/kassi-sorting.webp'), 'lokasi.webp', test: true);
        $data = ['name' => 'Bank dengan Foto', 'address' => 'Alamat bank'];

        $this->actingAs($this->kelurahan)->post(route('banks.store'), $data + ['photo' => $photo])
            ->assertRedirect(route('banks.index'))->assertSessionHasNoErrors();
        $bank = Bank::where('nama_bank_sampah', 'Bank dengan Foto')->sole();
        $photoUrl = route('banks.photo', $bank);
        $locationPhotoUrl = route('locations.photo', $bank);
        $firstPath = $bank->photo_path;
        $disk->assertExists($firstPath);
        $this->get(route('banks.index'))->assertOk()->assertSee($photoUrl)->assertSee('aria-label="Ubah data bank '.$bank->name.'"', false);
        $this->get(route('banks.show', $bank))->assertOk()->assertSee($photoUrl);
        $this->get($photoUrl)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->post(route('logout'))->assertRedirect();
        $this->get(route('home'))->assertOk()->assertSee($locationPhotoUrl)
            ->assertSee('Foto Bank dengan Foto')->assertSeeText('Foto belum tersedia');
        $this->get($locationPhotoUrl)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get($photoUrl)->assertRedirect(route('login'));
        $this->get(route('locations.photo', $this->bankA))->assertNotFound();

        $this->actingAs($this->manager)->get($photoUrl)->assertForbidden();
        $this->put(route('banks.update', $bank), $data + ['photo' => $photo])->assertForbidden();
        $bank->managers()->attach($this->manager);
        $this->get($photoUrl)->assertOk();
        $this->get(route('banks.index'))->assertOk()->assertSee($photoUrl);
        $this->putJson(route('banks.update', $bank), $data + ['photo' => UploadedFile::fake()->create('dokumen.pdf')])
            ->assertJsonValidationErrors('photo');
        $disk->assertExists($firstPath);
        $replacement = new UploadedFile(public_path('images/kassi-materials.webp'), 'lokasi-baru.webp', test: true);
        $this->put(route('banks.update', $bank), $data + ['photo' => $replacement])
            ->assertRedirect(route('banks.index'))->assertSessionHasNoErrors();
        $secondPath = $bank->refresh()->photo_path;
        $disk->assertMissing($firstPath);
        $disk->assertExists($secondPath);
        $replacementResponse = $this->get($locationPhotoUrl)->assertOk();
        $this->assertSame($disk->get($secondPath), $replacementResponse->streamedContent());

        $this->put(route('banks.update', $bank), $data + ['remove_photo' => '1'])
            ->assertRedirect(route('banks.index'))->assertSessionHasNoErrors();
        $this->assertNull($bank->refresh()->photo_path);
        $disk->assertMissing($secondPath);
        $this->get($photoUrl)->assertNotFound();
        $this->get($locationPhotoUrl)->assertNotFound();
        $this->get(route('home'))->assertOk()->assertDontSee($locationPhotoUrl)->assertSeeText('Foto belum tersedia');
    }

    public function test_manager_without_assignment_has_no_bank_data(): void
    {
        $unassigned = User::factory()->create(['role' => 'pengelola']);
        $this->depositForBankB();
        $this->actingAs($unassigned)->get(route('dashboard'))->assertOk()->assertDontSee('Nasabah B Rahasia');
        $this->get(route('reports.index'))->assertViewHas('rows', fn ($rows) => $rows->isEmpty());
        $this->postJson(route('deposits.store'), $this->payload())->assertForbidden();
    }
}
