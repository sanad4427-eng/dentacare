<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\User;
use App\Models\WorkingHour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Services, prices and working hours (admin only). */
class AdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_add_and_edit_a_service(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/services', ['name' => 'Filling', 'price' => 120, 'is_active' => 1])
            ->assertRedirect('/admin/services');

        $service = Service::where('name', 'Filling')->first();
        $this->actingAs($admin)->put("/admin/services/{$service->id}", ['name' => 'Filling', 'price' => 150, 'is_active' => 1]);
        $this->assertEquals(150, $service->fresh()->price);
    }

    public function test_receptionist_cannot_change_prices(): void
    {
        $this->actingAs(User::factory()->receptionist()->create())->get('/admin/services')->assertForbidden();
    }

    public function test_admin_sets_working_hours_one_row_per_day(): void
    {
        $admin = User::factory()->admin()->create();
        $dentist = User::factory()->dentist()->create();

        $this->actingAs($admin)->post('/admin/working-hours', ['dentist_id' => $dentist->id, 'day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '15:00']);
        // Saving the same day again replaces the hours instead of adding a second row.
        $this->actingAs($admin)->post('/admin/working-hours', ['dentist_id' => $dentist->id, 'day_of_week' => 1, 'start_time' => '10:00', 'end_time' => '14:00']);

        $this->assertSame(1, WorkingHour::count());
        $this->assertStringStartsWith('10:00', WorkingHour::first()->start_time);
    }

    public function test_end_time_must_be_after_start_time(): void
    {
        $admin = User::factory()->admin()->create();
        $dentist = User::factory()->dentist()->create();

        $this->actingAs($admin)->post('/admin/working-hours', ['dentist_id' => $dentist->id, 'day_of_week' => 1, 'start_time' => '15:00', 'end_time' => '09:00'])
            ->assertSessionHasErrors('end_time');
    }

    public function test_admin_pages_open(): void
    {
        $admin = User::factory()->admin()->create();
        $service = Service::factory()->create();

        $this->actingAs($admin)->get('/admin/services/create')->assertOk();
        $this->actingAs($admin)->get("/admin/services/{$service->id}/edit")->assertOk();
        $this->actingAs($admin)->get('/admin/working-hours')->assertOk();
    }
}
