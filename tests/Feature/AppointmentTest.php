<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Service;
use App\Models\User;
use App\Models\WorkingHour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AppointmentTest extends TestCase
{
    use RefreshDatabase;

    private User $receptionist;
    private User $dentist;
    private Patient $patient;
    private Service $service;
    private string $date;

    protected function setUp(): void
    {
        parent::setUp();

        $this->receptionist = User::factory()->receptionist()->create();
        $this->dentist = User::factory()->dentist()->create();
        $this->patient = Patient::factory()->create();
        $this->service = Service::factory()->create();

        // The dentist works every day from 09:00 to 15:00.
        foreach (range(0, 6) as $day) {
            WorkingHour::create(['dentist_id' => $this->dentist->id, 'day_of_week' => $day, 'start_time' => '09:00', 'end_time' => '15:00']);
        }

        $this->date = Carbon::tomorrow()->toDateString();
    }

    private function book(array $changes = [])
    {
        return $this->actingAs($this->receptionist)->post('/appointments', array_merge([
            'patient_id' => $this->patient->id, 'dentist_id' => $this->dentist->id,
            'service_id' => $this->service->id, 'appointment_date' => $this->date,
            'start_time' => '10:00', 'end_time' => '10:30',
        ], $changes));
    }

    public function test_receptionist_can_book_and_a_reminder_is_created(): void
    {
        $this->book()->assertRedirect()->assertSessionHasNoErrors();

        $appointment = Appointment::first();
        $this->assertSame('booked', $appointment->status);
        $this->assertSame($this->receptionist->id, $appointment->receptionist_id);
        $this->assertSame(Carbon::parse($this->date)->subDay()->toDateString(), $appointment->reminder->remind_date->toDateString());
    }

    public function test_same_dentist_same_time_is_refused(): void
    {
        $this->book();
        $this->book()->assertSessionHasErrors('start_time');
        $this->assertSame(1, Appointment::count());
    }

    public function test_overlapping_time_is_refused(): void
    {
        $this->book(); // 10:00–10:30
        $this->book(['start_time' => '10:15', 'end_time' => '10:45'])->assertSessionHasErrors('start_time');
    }

    public function test_back_to_back_appointments_are_allowed(): void
    {
        $this->book(); // 10:00–10:30
        $this->book(['start_time' => '10:30', 'end_time' => '11:00'])->assertSessionHasNoErrors();
        $this->assertSame(2, Appointment::count());
    }

    public function test_outside_working_hours_is_refused(): void
    {
        $this->book(['start_time' => '16:00', 'end_time' => '16:30'])->assertSessionHasErrors('start_time');
    }

    public function test_past_date_is_refused(): void
    {
        $this->book(['appointment_date' => Carbon::yesterday()->toDateString()])->assertSessionHasErrors('appointment_date');
    }

    public function test_cancelling_frees_the_slot(): void
    {
        $this->book();
        $appointment = Appointment::first();

        $this->actingAs($this->receptionist)->patch("/appointments/{$appointment->id}/cancel");
        $this->assertSame('cancelled', $appointment->fresh()->status);
        $this->assertNull($appointment->fresh()->reminder);

        $this->book()->assertSessionHasNoErrors();
        $this->assertSame(2, Appointment::count());
    }

    public function test_edit_can_keep_the_same_time(): void
    {
        $this->book();
        $appointment = Appointment::first();

        $this->actingAs($this->receptionist)->put("/appointments/{$appointment->id}", [
            'patient_id' => $this->patient->id, 'dentist_id' => $this->dentist->id,
            'service_id' => $this->service->id, 'appointment_date' => $this->date,
            'start_time' => '10:00', 'end_time' => '11:00',
        ])->assertSessionHasNoErrors();

        $this->assertSame('11:00:00', $appointment->fresh()->end_time);
    }

    public function test_dentist_sees_only_own_appointments_and_can_mark_done(): void
    {
        $this->book();
        $mine = Appointment::first();
        $other = Appointment::factory()->create(['appointment_date' => $this->date]);

        $this->actingAs($this->dentist)->get('/appointments?date='.$this->date)
            ->assertOk()
            ->assertSee($this->patient->first_name)
            ->assertDontSee($other->patient->first_name);

        $this->actingAs($this->dentist)->patch("/appointments/{$mine->id}/done");
        $this->assertSame('done', $mine->fresh()->status);

        $this->actingAs($this->dentist)->patch("/appointments/{$other->id}/done")->assertForbidden();
    }

    public function test_dentist_cannot_book(): void
    {
        $this->actingAs($this->dentist)->get('/appointments/create')->assertForbidden();
    }

    public function test_appointment_pages_open(): void
    {
        $this->book();
        $appointment = Appointment::first();

        $this->actingAs($this->receptionist)->get('/appointments/create')->assertOk();
        $this->actingAs($this->receptionist)->get("/appointments/{$appointment->id}/edit")->assertOk();
        $this->actingAs($this->receptionist)->get('/appointments?date=all')->assertOk();
    }

    public function test_wrong_date_in_the_list_address_shows_today(): void
    {
        $this->actingAs($this->receptionist)->get(route('appointments.index', ['date' => 'not-a-date']))->assertOk();
    }
}
