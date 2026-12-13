<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Reminder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReminderTest extends TestCase
{
    use RefreshDatabase;

    private User $receptionist;

    protected function setUp(): void
    {
        parent::setUp();
        $this->receptionist = User::factory()->receptionist()->create();
    }

    /** An appointment on $date with its reminder one day before. */
    private function appointmentOn(string $date, string $status = 'booked'): Appointment
    {
        $appointment = Appointment::factory()->create(['appointment_date' => $date, 'status' => $status]);
        Reminder::create([
            'appointment_id' => $appointment->id,
            'remind_date' => Carbon::parse($date)->subDay()->toDateString(),
            'status' => 'pending',
        ]);

        return $appointment;
    }

    public function test_due_list_shows_tomorrows_appointments_only(): void
    {
        $tomorrow = $this->appointmentOn(Carbon::tomorrow()->toDateString());
        $nextWeek = $this->appointmentOn(Carbon::today()->addWeek()->toDateString());

        $this->actingAs($this->receptionist)->get(route('reminders.index'))
            ->assertOk()
            ->assertSee($tomorrow->patient->phone)
            ->assertDontSee($nextWeek->patient->phone);

        $this->actingAs($this->receptionist)->get(route('reminders.index', ['show' => 'upcoming']))
            ->assertOk()
            ->assertSee($nextWeek->patient->phone);
    }

    public function test_reminders_of_done_appointments_are_hidden(): void
    {
        $done = $this->appointmentOn(Carbon::tomorrow()->toDateString(), 'done');

        $this->actingAs($this->receptionist)->get(route('reminders.index'))
            ->assertOk()
            ->assertDontSee($done->patient->phone);
    }

    public function test_marking_done_saves_who_and_when(): void
    {
        $appointment = $this->appointmentOn(Carbon::tomorrow()->toDateString());
        $reminder = $appointment->reminder ?? Reminder::where('appointment_id', $appointment->id)->first();

        $this->actingAs($this->receptionist)->patch(route('reminders.done', $reminder))->assertRedirect();

        $reminder->refresh();
        $this->assertSame('done', $reminder->status);
        $this->assertSame($this->receptionist->id, (int) $reminder->done_by);
        $this->assertNotNull($reminder->done_at);

        $this->actingAs($this->receptionist)->get(route('reminders.index', ['show' => 'done']))
            ->assertOk()
            ->assertSee($this->receptionist->name);
    }

    public function test_dashboard_counts_reminders_to_call(): void
    {
        $this->appointmentOn(Carbon::tomorrow()->toDateString());
        $this->appointmentOn(Carbon::tomorrow()->toDateString());

        $this->actingAs($this->receptionist)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Reminders to call');
    }

    public function test_dentist_cannot_open_reminders(): void
    {
        $dentist = User::factory()->dentist()->create();

        $this->actingAs($dentist)->get(route('reminders.index'))->assertForbidden();
    }
}
