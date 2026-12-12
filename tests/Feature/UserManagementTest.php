<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Role-based access and the admin's user management pages. */
class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_open_user_management(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/admin/users')->assertOk();
        $this->actingAs(User::factory()->dentist()->create())->get('/admin/users')->assertForbidden();
        $this->actingAs(User::factory()->receptionist()->create())->get('/admin/users')->assertForbidden();
    }

    public function test_admin_can_add_a_dentist(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Dr. Sara', 'username' => 'sara', 'role' => 'dentist', 'specialty' => 'Surgery',
            'password' => 'secret123', 'password_confirmation' => 'secret123', 'is_active' => 1,
        ])->assertRedirect('/admin/users');

        $sara = User::where('username', 'sara')->first();
        $this->assertSame('dentist', $sara->role);
        $this->assertTrue(Hash::check('secret123', $sara->password)); // stored hashed
        $this->assertNotSame('secret123', $sara->password);
    }

    public function test_username_must_be_unique_and_dentist_needs_specialty(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'boss']);

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'X', 'username' => 'boss', 'role' => 'dentist',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertSessionHasErrors(['username', 'specialty']);
    }

    public function test_editing_without_password_keeps_the_old_one(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->receptionist()->create();
        $oldHash = $user->password;

        $this->actingAs($admin)->put("/admin/users/{$user->id}", [
            'name' => 'New Name', 'username' => $user->username, 'role' => 'receptionist',
            'password' => '', 'password_confirmation' => '', 'is_active' => 1,
        ])->assertRedirect('/admin/users');

        $user->refresh();
        $this->assertSame('New Name', $user->name);
        $this->assertSame($oldHash, $user->password);
    }

    public function test_admin_can_disable_an_account_but_not_their_own(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->receptionist()->create();

        $this->actingAs($admin)->patch("/admin/users/{$user->id}/toggle");
        $this->assertFalse($user->fresh()->is_active);

        $this->actingAs($admin)->patch("/admin/users/{$admin->id}/toggle");
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_disabled_user_is_stopped_on_next_admin_page(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->update(['is_active' => false]);

        $this->actingAs($admin)->get('/admin/users')->assertRedirect('/login');
    }

    public function test_add_and_edit_pages_open(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->dentist()->create();

        $this->actingAs($admin)->get('/admin/users/create')->assertOk()->assertSee('Add user');
        $this->actingAs($admin)->get("/admin/users/{$user->id}/edit")->assertOk()->assertSee($user->username);
        $this->actingAs($admin)->get('/admin/users?role=dentist')->assertOk()->assertSee($user->name);
    }
}
