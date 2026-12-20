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
        $this->get(route('login'))->assertOk()->assertSee('Nomor HP atau email')->assertSee('Kata sandi');
        $this->get(route('home'))->assertOk()
            ->assertSee(asset('images/recycle.svg'))
            ->assertSeeInOrder(['<header', route('login'), 'Login', '</header>'], false)
            ->assertDontSee(route('dashboard'))->assertDontSee(route('logout'));
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_invalid_password_does_not_authenticate_user(): void
    {
        User::factory()->create(['email' => 'petugas@example.test']);
        $this->post(route('login.store'), ['email' => 'petugas@example.test', 'password' => 'incorrect'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
