<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Service;
use App\Models\ToothRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoicePaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $receptionist;
    private Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->receptionist = User::factory()->receptionist()->create();
        $dentist = User::factory()->dentist()->create();
        $patient = Patient::factory()->create();
        $service = Service::factory()->create(['price' => 300]);

        $this->invoice = Invoice::openFor($patient->id);
        ToothRecord::create([
            'patient_id' => $patient->id, 'dentist_id' => $dentist->id, 'service_id' => $service->id,
            'invoice_id' => $this->invoice->id, 'diagnosis' => 'Crown', 'price' => 300, 'treated_at' => now(),
        ]);
        $this->invoice->recalculate();
    }

    private function pay($amount)
    {
        return $this->actingAs($this->receptionist)
            ->post(route('invoices.payments.store', $this->invoice), ['amount' => $amount]);
    }

    public function test_partial_then_full_payment_updates_the_status(): void
    {
        $this->pay(100)->assertSessionHasNoErrors();
        $this->invoice->refresh();
        $this->assertSame('partial', $this->invoice->status);
        $this->assertEquals(100, $this->invoice->paid_amount);
        $this->assertEquals(200, $this->invoice->remaining_amount);

        $this->pay(200)->assertSessionHasNoErrors();
        $this->assertSame('paid', $this->invoice->fresh()->status);
    }

    public function test_payment_records_who_received_it(): void
    {
        $this->pay(50);

        $this->assertDatabaseHas('payments', ['invoice_id' => $this->invoice->id, 'receptionist_id' => $this->receptionist->id]);
    }

    public function test_cannot_pay_more_than_the_remaining_amount(): void
    {
        $this->pay(301)->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_amount_must_be_positive(): void
    {
        $this->pay(0)->assertSessionHasErrors('amount');
        $this->pay(-5)->assertSessionHasErrors('amount');
    }

    public function test_dentist_cannot_record_payments(): void
    {
        $dentist = User::factory()->dentist()->create();

        $this->actingAs($dentist)->post(route('invoices.payments.store', $this->invoice), ['amount' => 10])
            ->assertForbidden();
    }

    public function test_invoice_pages_load_and_filter(): void
    {
        $this->pay(100);

        $this->actingAs($this->receptionist)->get(route('invoices.index'))->assertOk()->assertSee('#'.$this->invoice->id);
        $this->actingAs($this->receptionist)->get(route('invoices.index', ['status' => 'paid']))->assertOk()->assertDontSee('#'.$this->invoice->id.'<');
        $this->actingAs($this->receptionist)->get(route('invoices.show', $this->invoice))
            ->assertOk()->assertSee('300.00 LYD')->assertSee('200.00 LYD');
    }
}
