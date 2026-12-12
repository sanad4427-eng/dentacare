<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Service;
use App\Models\ToothRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DentalChartTest extends TestCase
{
    use RefreshDatabase;

    private User $dentist;
    private Patient $patient;
    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dentist = User::factory()->dentist()->create();
        $this->patient = Patient::factory()->create();
        $this->service = Service::factory()->create(['price' => 150]);
    }

    private function addTreatment(array $overrides = [])
    {
        return $this->actingAs($this->dentist)->post(route('tooth-records.store', $this->patient), $overrides + [
            'service_id' => $this->service->id,
            'tooth_number' => 36,
            'diagnosis' => 'Deep caries',
            'treated_at' => now()->toDateString(),
        ]);
    }

    public function test_dentist_adds_treatment_and_it_goes_on_an_invoice(): void
    {
        $this->addTreatment()->assertRedirect(route('patients.show', $this->patient));

        $record = ToothRecord::first();
        $this->assertSame(36, (int) $record->tooth_number);
        $this->assertEquals(150, $record->price);
        $this->assertNotNull($record->invoice_id);

        $invoice = Invoice::first();
        $this->assertEquals(150, $invoice->total_amount);
        $this->assertSame('unpaid', $invoice->status);
    }

    public function test_price_is_copied_so_later_price_changes_do_not_change_old_records(): void
    {
        $this->addTreatment();
        $this->service->update(['price' => 999]);

        $this->assertEquals(150, ToothRecord::first()->price);
        $this->assertEquals(150, Invoice::first()->total_amount);
    }

    public function test_second_treatment_is_added_to_the_same_open_invoice(): void
    {
        $this->addTreatment();
        $this->addTreatment(['tooth_number' => 11]);

        $this->assertSame(1, Invoice::count());
        $this->assertEquals(300, Invoice::first()->total_amount);
    }

    public function test_a_paid_invoice_is_closed_and_a_new_one_is_opened(): void
    {
        $this->addTreatment();
        $invoice = Invoice::first();
        $invoice->payments()->create(['receptionist_id' => $this->dentist->id, 'amount' => 150, 'paid_at' => now()]);
        $invoice->refreshStatus();

        $this->addTreatment(['tooth_number' => 21]);

        $this->assertSame(2, Invoice::count());
    }

    public function test_tooth_number_must_be_a_real_tooth(): void
    {
        $this->addTreatment(['tooth_number' => 19])->assertSessionHasErrors('tooth_number');
        $this->addTreatment(['tooth_number' => 50])->assertSessionHasErrors('tooth_number');
        $this->assertSame(0, ToothRecord::count());
    }

    public function test_treatment_without_a_tooth_is_allowed(): void
    {
        $this->addTreatment(['tooth_number' => null])->assertSessionHasNoErrors();
        $this->assertNull(ToothRecord::first()->tooth_number);
    }

    public function test_receptionist_cannot_add_treatment(): void
    {
        $receptionist = User::factory()->receptionist()->create();

        $this->actingAs($receptionist)->post(route('tooth-records.store', $this->patient), [
            'service_id' => $this->service->id, 'diagnosis' => 'x', 'treated_at' => now()->toDateString(),
        ])->assertForbidden();
    }

    public function test_dentist_can_remove_own_record_and_total_is_recalculated(): void
    {
        $this->addTreatment();
        $this->addTreatment(['tooth_number' => 11]);
        $record = ToothRecord::first();

        $this->actingAs($this->dentist)->delete(route('tooth-records.destroy', $record))->assertRedirect();

        $this->assertSame(1, ToothRecord::count());
        $this->assertEquals(150, Invoice::first()->total_amount);
    }

    public function test_dentist_cannot_remove_another_dentists_record(): void
    {
        $this->addTreatment();
        $other = User::factory()->dentist()->create();

        $this->actingAs($other)->delete(route('tooth-records.destroy', ToothRecord::first()))->assertForbidden();
    }

    public function test_record_on_an_invoice_with_payments_cannot_be_removed(): void
    {
        $this->addTreatment();
        Invoice::first()->payments()->create(['receptionist_id' => $this->dentist->id, 'amount' => 50, 'paid_at' => now()]);

        $this->actingAs($this->dentist)->delete(route('tooth-records.destroy', ToothRecord::first()))
            ->assertSessionHas('error');

        $this->assertSame(1, ToothRecord::count());
    }

    public function test_patient_page_shows_the_chart_for_a_dentist(): void
    {
        $this->addTreatment();

        $this->actingAs($this->dentist)->get(route('patients.show', $this->patient))
            ->assertOk()
            ->assertSee('Dental chart')
            ->assertSee('Deep caries')
            ->assertSee('Add treatment');
    }
}
