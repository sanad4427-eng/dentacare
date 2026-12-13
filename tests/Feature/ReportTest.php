<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Service;
use App\Models\ToothRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_money_and_dentist_numbers(): void
    {
        $admin = User::factory()->admin()->create();
        $receptionist = User::factory()->receptionist()->create(['name' => 'Salma Test']);
        $dentist = User::factory()->dentist()->create(['name' => 'Dr. Report']);
        $patient = Patient::factory()->create();
        $service = Service::factory()->create(['name' => 'Scaling', 'price' => 200]);

        Appointment::factory()->create([
            'dentist_id' => $dentist->id, 'appointment_date' => now()->toDateString(), 'status' => 'done',
        ]);

        $invoice = Invoice::openFor($patient->id);
        ToothRecord::create([
            'patient_id' => $patient->id, 'dentist_id' => $dentist->id, 'service_id' => $service->id,
            'invoice_id' => $invoice->id, 'diagnosis' => 'Tartar', 'price' => 200, 'treated_at' => now(),
        ]);
        $invoice->recalculate();
        $invoice->payments()->create(['receptionist_id' => $receptionist->id, 'amount' => 80, 'paid_at' => now()]);
        $invoice->refreshStatus();

        $this->actingAs($admin)->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('200.00 LYD')   // billed
            ->assertSee('80.00 LYD')    // received
            ->assertSee('120.00 LYD')   // still owed
            ->assertSee('Dr. Report')
            ->assertSee('Scaling')
            ->assertSee('Salma Test');
    }

    public function test_period_filter_excludes_other_dates(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.reports.index', ['from' => '2020-01-01', 'to' => '2020-01-31']))
            ->assertOk()
            ->assertSee('No treatments in this period.');
    }

    public function test_to_date_cannot_be_before_from_date(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.reports.index', ['from' => '2026-02-01', 'to' => '2026-01-01']))
            ->assertSessionHasErrors('to');
    }

    public function test_only_admin_opens_reports(): void
    {
        $receptionist = User::factory()->receptionist()->create();

        $this->actingAs($receptionist)->get(route('admin.reports.index'))->assertForbidden();
    }
}
