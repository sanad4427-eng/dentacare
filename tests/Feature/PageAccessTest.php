<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Patient;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Opens every main page with every role on the sample data.
 * A page must open (200) or be refused (403), and never crash (500).
 */
class PageAccessTest extends TestCase
{
    use RefreshDatabase;

    /** page => roles that may open it */
    private array $pages = [
        '/dashboard' => ['admin', 'dentist', 'receptionist'],
        '/patients' => ['admin', 'receptionist'],
        '/patients/create' => ['admin', 'receptionist'],
        '/patients/{patient}' => ['admin', 'dentist', 'receptionist'],
        '/patients/{patient}/edit' => ['admin', 'receptionist'],
        '/appointments' => ['admin', 'dentist', 'receptionist'],
        '/appointments?date=all' => ['admin', 'dentist', 'receptionist'],
        '/appointments/create' => ['admin', 'receptionist'],
        '/invoices' => ['admin', 'receptionist'],
        '/invoices/{invoice}' => ['admin', 'receptionist'],
        '/reminders' => ['admin', 'receptionist'],
        '/reminders?show=done' => ['admin', 'receptionist'],
        '/admin/users' => ['admin'],
        '/admin/users/create' => ['admin'],
        '/admin/services' => ['admin'],
        '/admin/working-hours' => ['admin'],
        '/admin/reports' => ['admin'],
    ];

    public function test_every_page_opens_for_allowed_roles_and_is_refused_for_others(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Real ids (on MySQL the ids do not restart at 1 between tests).
        $ids = ['{patient}' => Patient::min('id'), '{invoice}' => Invoice::min('id')];

        foreach (['admin', 'dentist', 'receptionist'] as $role) {
            $user = User::where('role', $role)->firstOrFail();

            foreach ($this->pages as $page => $allowed) {
                $status = $this->actingAs($user)->get(strtr($page, $ids))->status();
                $expected = in_array($role, $allowed) ? 200 : 403;

                $this->assertSame($expected, $status, "$role opening $page");
            }
        }
    }

    public function test_guest_is_sent_to_login(): void
    {
        foreach (array_keys($this->pages) as $page) {
            $this->get(strtr($page, ['{patient}' => 1, '{invoice}' => 1]))->assertRedirect(route('login'));
        }
    }
}
