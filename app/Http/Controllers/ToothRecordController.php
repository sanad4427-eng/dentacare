<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Service;
use App\Models\ToothRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Dental chart — dentists only.
 * Each new record:
 *   1) copies the CURRENT price of the service (later price changes do not affect it),
 *   2) is added to the patient's open invoice, whose total is recalculated.
 */
class ToothRecordController extends Controller
{
    /** POST /patients/{patient}/tooth-records */
    public function store(Request $request, Patient $patient): RedirectResponse
    {
        $data = $request->validate([
            'service_id' => ['required', Rule::exists('services', 'id')->where('is_active', true)],
            'tooth_number' => ['nullable', 'integer', Rule::in(ToothRecord::validToothNumbers())],
            'diagnosis' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'treated_at' => ['required', 'date', 'before_or_equal:today'],
            // The visit must belong to this patient.
            'appointment_id' => ['nullable', Rule::exists('appointments', 'id')->where('patient_id', $patient->id)],
        ]);

        DB::transaction(function () use ($data, $patient, $request) {
            $invoice = Invoice::openFor($patient->id);

            ToothRecord::create($data + [
                'patient_id' => $patient->id,
                'dentist_id' => $request->user()->id,
                'price' => Service::findOrFail($data['service_id'])->price, // copy the price now
                'invoice_id' => $invoice->id,
            ]);

            $invoice->recalculate();

            // Treating the patient during a booked visit closes that visit.
            if (! empty($data['appointment_id'])) {
                Appointment::whereKey($data['appointment_id'])
                    ->where('status', Appointment::STATUS_BOOKED)
                    ->update(['status' => Appointment::STATUS_DONE]);
            }
        });

        return redirect()->route('patients.show', $patient)->with('success', 'Treatment added to the dental chart and the invoice.');
    }

    /** DELETE /tooth-records/{toothRecord} — fix a mistake. */
    public function destroy(Request $request, ToothRecord $toothRecord): RedirectResponse
    {
        if ($toothRecord->dentist_id !== $request->user()->id) {
            abort(403, 'You can only remove your own records.');
        }

        $invoice = $toothRecord->invoice;

        // Money was already paid on this invoice: changing it would make the accounts wrong.
        if ($invoice && $invoice->payments()->exists()) {
            return back()->with('error', 'This treatment is on an invoice that has payments, so it cannot be removed.');
        }

        DB::transaction(function () use ($toothRecord, $invoice) {
            $toothRecord->delete();
            $invoice?->recalculate();
        });

        return back()->with('success', 'Record removed.');
    }
}
