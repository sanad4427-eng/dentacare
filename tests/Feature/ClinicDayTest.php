<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Reminder;
use App\Models\Service;
use App\Models\User;
use App\Models\WorkingHour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * One full visit, from booking to payment, done the way the three roles do it in the app.
 */
class ClinicDayTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_visit_from_booking_to_payment(): void
    {
        $admin = User::factory()->admin()->create();
        $receptionist = User::factory()->receptionist()->create();
        $dentist = User::factory()->dentist()->create();
        $service = Service::factory()->create(['price' => 250]);
        foreach (range(0, 6) as $day) {
            WorkingHour::create(['dentist_id' => $dentist->id, 'day_of_week' => $day, 'start_time' => '09:00', 'end_time' => '17:00']);
        }
        $tomorrow = Carbon::tomorrow()->toDateString();

        // 1) Receptionist registers the patient.
        $this->actingAs($receptionist)->post(route('patients.store'), [
            'first_name' => 'Ali', 'last_name' => 'Salem', 'phone' => '0912345678',
            'date_of_birth' => '1995-05-10', 'gender' => 'male',
        ])->assertSessionHasNoErrors();
        $patient = Patient::where('phone', '0912345678')->firstOrFail();

        // 2) Receptionist books tomorrow at 10:00; a reminder for today is made.
        $this->actingAs($receptionist)->post(route('appointments.store'), [
            'patient_id' => $patient->id, 'dentist_id' => $dentist->id, 'service_id' => $service->id,
            'appointment_date' => $tomorrow, 'start_time' => '10:00', 'end_time' => '10:30',
        ])->assertSessionHasNoErrors();
        $appointment = Appointment::firstOrFail();
        $reminder = Reminder::where('appointment_id', $appointment->id)->firstOrFail();
        $this->assertSame(Carbon::today()->toDateString(), $reminder->remind_date->toDateString());

        // 3) Receptionist sees the reminder, calls the patient, marks it done.
        $this->actingAs($receptionist)->get(route('reminders.index'))->assertSee('0912345678');
        $this->actingAs($receptionist)->patch(route('reminders.done', $reminder));
        $this->assertSame('done', $reminder->fresh()->status);

        // 4) The same slot cannot be booked twice.
        $other = Patient::factory()->create();
        $this->actingAs($receptionist)->post(route('appointments.store'), [
            'patient_id' => $other->id, 'dentist_id' => $dentist->id, 'service_id' => $service->id,
            'appointment_date' => $tomorrow, 'start_time' => '10:15', 'end_time' => '10:45',
        ])->assertSessionHasErrors();

        // 5) Dentist treats tooth 26 during the visit: the visit closes and an invoice of 250 is made.
        $this->actingAs($dentist)->post(route('tooth-records.store', $patient), [
            'service_id' => $service->id, 'tooth_number' => 26, 'diagnosis' => 'Caries',
            'treated_at' => Carbon::today()->toDateString(), 'appointment_id' => $appointment->id,
        ])->assertSessionHasNoErrors();
        $this->assertSame('done', $appointment->fresh()->status);
        $invoice = Invoice::firstOrFail();
        $this->assertEquals(250, $invoice->total_amount);

        // 6) Receptionist takes 100 now and 150 later.
        $this->actingAs($receptionist)->post(route('invoices.payments.store', $invoice), ['amount' => 100]);
        $this->assertSame('partial', $invoice->fresh()->status);
        $this->actingAs($receptionist)->post(route('invoices.payments.store', $invoice), ['amount' => 150]);
        $this->assertSame('paid', $invoice->fresh()->status);

        // 7) The admin's report shows the money received.
        $this->actingAs($admin)->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('250.00 LYD');
    }
}
