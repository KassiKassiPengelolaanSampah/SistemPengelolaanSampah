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
        foreach (['dashboard', 'banks.index', 'customers.index', 'deposits.index', 'reports.index', 'reports.export', 'managers.index'] as $route) {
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

    public function test_invalid_password_does_not_authenticate_user(): void
    {
        User::factory()->create(['email' => 'petugas@example.test']);
        $this->post(route('login.store'), ['email' => 'petugas@example.test', 'password' => 'incorrect'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
