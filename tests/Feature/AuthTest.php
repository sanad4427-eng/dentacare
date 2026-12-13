<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Login, logout and redirects for guests. */
class AuthTest extends TestCase
{
    use RefreshDatabase; // fresh empty database for every test

    public function test_login_page_opens(): void
    {
        $this->get('/login')->assertOk()->assertSee('Username');
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_user_can_log_in_with_username_and_password(): void
    {
        $user = User::factory()->create(['username' => 'salma']);

        $this->post('/login', ['username' => 'salma', 'password' => 'password'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_refused(): void
    {
        User::factory()->create(['username' => 'salma']);

        $this->post('/login', ['username' => 'salma', 'password' => 'wrong-password'])
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_disabled_account_cannot_log_in(): void
    {
        User::factory()->inactive()->create(['username' => 'old']);

        $this->post('/login', ['username' => 'old', 'password' => 'password'])
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_user_can_log_out(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_each_role_sees_its_dashboard(): void
    {
        foreach (['admin', 'dentist', 'receptionist'] as $role) {
            $user = User::factory()->{$role}()->create();
            $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee($user->name);
        }
    }

    public function test_too_many_wrong_passwords_wait_a_minute(): void
    {
        $user = User::factory()->create(['username' => 'salma']);

        foreach (range(1, 5) as $try) {
            $this->post('/login', ['username' => 'salma', 'password' => 'wrong'])->assertSessionHasErrors('username');
        }

        // Even the right password is refused until the minute passes.
        $this->post('/login', ['username' => 'salma', 'password' => 'password'])
            ->assertSessionHasErrors('username');
        $this->assertStringContainsString('Too many wrong tries', session('errors')->first('username'));
        $this->assertGuest();
    }
}
