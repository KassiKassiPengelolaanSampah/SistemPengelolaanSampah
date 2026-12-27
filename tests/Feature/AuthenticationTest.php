<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_for_protected_pages(): void
    {
        foreach (['dashboard', 'banks.index', 'customers.index', 'deposits.index', 'reports.index', 'reports.excel', 'managers.index'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
    }

    public function test_user_can_log_in_and_log_out(): void
    {
        User::factory()->create(['email' => 'petugas@example.test', 'password' => 'a-valid-password']);
        $this->post(route('login.store'), ['email' => 'petugas@example.test', 'password' => 'a-valid-password'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_public_home_offers_login_even_with_an_active_manager_session(): void
    {
        $manager = User::factory()->create(['name' => 'Pengelola Contoh 1', 'role' => 'pengelola']);
        $this->actingAs($manager)->get(route('home'))->assertOk()
            ->assertSeeInOrder(['<header', route('logout'), 'Login', '</header>'], false)
            ->assertDontSee($manager->name)->assertDontSee('Dashboard')->assertDontSee('Ganti akun');
        $this->assertAuthenticatedAs($manager);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get(route('login'))->assertOk()->assertSee('Nomor HP, email, atau username')->assertSee('Kata sandi');
        $this->get(route('home'))->assertOk()
            ->assertSee(asset('images/kassi-icon.png'))
            ->assertSeeInOrder(['<header', route('login'), 'Login', '</header>'], false)
            ->assertDontSee(route('dashboard'))->assertDontSee(route('logout'));
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_manager_sidebar_groups_daily_tasks_before_reports_and_bank_data(): void
    {
        $manager = User::factory()->create(['role' => 'pengelola']);

        $this->actingAs($manager)->get(route('deposits.index'))->assertOk()
            ->assertSeeTextInOrder([
                'Menu utama', 'Ringkasan', 'Setoran', 'Buku tabungan', 'Buku rekap anorganik',
                'Rekap dan residu', 'Rekap bulanan', 'Residu ke TPA',
                'Data bank', 'Profil bank', 'Nasabah',
            ])
            ->assertSee('aria-label="Ciutkan sidebar"', false)
            ->assertSeeInOrder([route('deposits.index'), 'aria-current="page"', route('savings.index')], false)
            ->assertDontSee(route('managers.index'));
    }

    public function test_kelurahan_sidebar_shows_management_links_separately_from_residents(): void
    {
        $resident = User::factory()->create(['role' => 'masyarakat']);
        $district = User::factory()->create(['role' => 'kelurahan']);

        $this->actingAs($resident)->get(route('deposits.index'))->assertOk()
            ->assertSeeTextInOrder(['Ruang warga', 'Ringkasan', 'Setoran saya', 'Tabungan saya', 'Laporan saya'])
            ->assertDontSee(route('customers.index'))->assertDontSee(route('processing.index'));
        $this->actingAs($district)->get(route('deposits.index'))->assertOk()
            ->assertSeeText('Bank sampah')->assertSee(route('managers.index'))
            ->assertSeeTextInOrder(['Pengaturan', 'Pengelola & penugasan'])
            ->assertDontSee(route('waste-types.index'))->assertDontSee(route('prices.index'))
            ->assertDontSee(route('savings.index'));
    }

    public function test_former_admin_role_cannot_log_in_or_use_an_existing_session(): void
    {
        $formerAdmin = User::factory()->create(['role' => 'admin_sistem', 'password' => 'a-valid-password']);

        $this->post(route('login.store'), ['email' => $formerAdmin->email, 'password' => 'a-valid-password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($formerAdmin)->get(route('dashboard'))->assertForbidden();
        $this->getJson('/api/v1/session')->assertForbidden();
        $this->post(route('logout'))->assertRedirect(route('login'));
    }

    public function test_only_kelurahan_can_access_profile(): void
    {
        foreach (['pengelola', 'masyarakat'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get(route('profile.edit'))->assertForbidden();
            $this->patch(route('profile.update'))->assertForbidden();
        }
    }

    public function test_kelurahan_can_change_own_login_credentials(): void
    {
        $user = User::factory()->create(['role' => 'kelurahan', 'password' => 'old-password']);
        $this->actingAs($user)->get(route('profile.edit'))->assertOk()->assertSee('Profil saya');
        $this->patch(route('profile.update'), [
            'name' => 'Kassi', 'username' => 'Kassi_01', 'email' => 'baru@example.test',
            'current_password' => 'old-password', 'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123', 'role' => 'pengelola',
        ])->assertSessionHasNoErrors()->assertRedirect(route('profile.edit'));
        $this->assertSame('kelurahan', $user->refresh()->role);
        $this->assertSame('Kassi', $user->name);
        $this->post(route('logout'));
        $this->post(route('login.store'), ['email' => 'Kassi_01', 'password' => 'new-password-123'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_profile_checks_credentials_and_preserves_password_when_blank(): void
    {
        $user = User::factory()->create(['role' => 'kelurahan', 'password' => 'old-password']);
        $other = User::factory()->create(['username' => 'taken']);
        $hash = $user->password;
        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => 'Kassi', 'username' => 'taken', 'email' => $other->email,
            'current_password' => 'wrong', 'password' => 'new-password-123',
        ])->assertSessionHasErrors(['current_password', 'email', 'username', 'password']);
        $this->patch(route('profile.update'), [
            'name' => 'Kassi', 'email' => $user->email, 'password' => '', 'current_password' => 'old-password',
        ])->assertSessionHasNoErrors();
        $this->assertSame($hash, $user->refresh()->password);
    }

    public function test_invalid_password_does_not_authenticate_user(): void
    {
        User::factory()->create(['email' => 'petugas@example.test']);
        $this->post(route('login.store'), ['email' => 'petugas@example.test', 'password' => 'incorrect'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
