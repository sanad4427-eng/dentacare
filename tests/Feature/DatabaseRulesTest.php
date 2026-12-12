<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\TreatmentPlan;
use App\Models\TreatmentSession;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The business rules that live in the database design. */
class DatabaseRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_refuses_double_booking_for_the_same_dentist(): void
    {
        $first = Appointment::factory()->create();

        $this->expectException(QueryException::class);

        // Same dentist, same date, same start time -> refused.
        Appointment::factory()->create([
            'dentist_id' => $first->dentist_id,
            'appointment_date' => $first->appointment_date,
            'start_time' => $first->start_time,
        ]);
    }

    public function test_another_dentist_can_have_the_same_time(): void
    {
        $first = Appointment::factory()->create();

        Appointment::factory()->create([
            'appointment_date' => $first->appointment_date,
            'start_time' => $first->start_time,
        ]); // different dentist from the factory

        $this->assertSame(2, Appointment::count());
    }

    public function test_cancelled_appointment_frees_the_slot(): void
    {
        $first = Appointment::factory()->create();
        $first->update(['status' => Appointment::STATUS_CANCELLED]);

        Appointment::factory()->create([
            'dentist_id' => $first->dentist_id,
            'appointment_date' => $first->appointment_date,
            'start_time' => $first->start_time,
        ]);

        $this->assertSame(2, Appointment::count());
    }

    public function test_paid_and_remaining_are_calculated_from_payments(): void
    {
        $invoice = Invoice::create(['patient_id' => Patient::factory()->create()->id, 'total_amount' => 350]);
        $receptionist = User::factory()->receptionist()->create();

        Payment::create(['invoice_id' => $invoice->id, 'receptionist_id' => $receptionist->id, 'amount' => 150, 'paid_at' => now()]);
        $invoice->refreshStatus();

        $this->assertEquals(150, $invoice->paid_amount);
        $this->assertEquals(200, $invoice->remaining_amount);
        $this->assertSame('partial', $invoice->status);

        Payment::create(['invoice_id' => $invoice->id, 'receptionist_id' => $receptionist->id, 'amount' => 200, 'paid_at' => now()]);
        $invoice->refreshStatus();
        $this->assertSame('paid', $invoice->status);
    }

    public function test_deleting_a_treatment_plan_deletes_its_sessions(): void
    {
        $plan = TreatmentPlan::create([
            'patient_id' => Patient::factory()->create()->id,
            'dentist_id' => User::factory()->dentist()->create()->id,
            'title' => 'Root canal – tooth 36', 'start_date' => now()->toDateString(),
        ]);
        $plan->sessions()->create(['session_number' => 1, 'procedure' => 'Cleaning', 'expected_date' => now()->toDateString()]);

        $plan->delete();

        $this->assertSame(0, TreatmentSession::count());
    }

    public function test_sample_data_seeder_runs(): void
    {
        $this->seed();

        $this->assertSame(4, User::count());
        $this->assertTrue(User::where('username', 'admin')->exists());
    }
}
