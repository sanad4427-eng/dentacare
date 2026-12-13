<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\ToothRecord;
use App\Models\TreatmentPlan;
use App\Models\TreatmentSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Treatment plans and their sessions — dentists only.
 * A dentist can only change the plans they created.
 */
class TreatmentPlanController extends Controller
{
    /** POST /patients/{patient}/treatment-plans */
    public function store(Request $request, Patient $patient): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'start_date' => ['required', 'date'],
        ]);

        $patient->treatmentPlans()->create($data + [
            'dentist_id' => $request->user()->id,
            'status' => 'active',
        ]);

        return back()->with('success', 'Treatment plan created. Now add its sessions.');
    }

    /** PATCH /treatment-plans/{plan} — mark the plan completed or cancelled. */
    public function update(Request $request, TreatmentPlan $plan): RedirectResponse
    {
        $this->authorizeOwner($request, $plan);

        $data = $request->validate(['status' => ['required', Rule::in(['active', 'completed', 'cancelled'])]]);
        $plan->update($data);

        return back()->with('success', 'Plan status changed to '.$data['status'].'.');
    }

    /** DELETE /treatment-plans/{plan} — its sessions are deleted too (cascade). */
    public function destroy(Request $request, TreatmentPlan $plan): RedirectResponse
    {
        $this->authorizeOwner($request, $plan);
        $plan->delete();

        return back()->with('success', 'Plan and its sessions deleted.');
    }

    /** POST /treatment-plans/{plan}/sessions */
    public function addSession(Request $request, TreatmentPlan $plan): RedirectResponse
    {
        $this->authorizeOwner($request, $plan);

        if ($plan->status !== 'active') {
            return back()->with('error', 'Sessions can only be added to an active plan.');
        }

        $data = $request->validate([
            'procedure' => ['required', 'string', 'max:150'],
            'tooth_number' => ['nullable', 'integer', Rule::in(ToothRecord::validToothNumbers())],
            'expected_date' => ['required', 'date'],
        ]);

        // The next number: 1, 2, 3 …
        $data['session_number'] = ($plan->sessions()->max('session_number') ?? 0) + 1;
        $data['status'] = 'planned';

        $plan->sessions()->create($data);

        return back()->with('success', 'Session added.');
    }

    /** PATCH /treatment-sessions/{session}/done */
    public function sessionDone(Request $request, TreatmentSession $session): RedirectResponse
    {
        $this->authorizeOwner($request, $session->plan);

        if ($session->plan->status !== 'active') {
            return back()->with('error', 'This plan is not active.');
        }

        $session->update(['status' => 'done', 'done_at' => now()->toDateString()]);

        // When every session is done, the plan is completed.
        $plan = $session->plan;
        if ($plan->sessions()->where('status', 'planned')->doesntExist()) {
            $plan->update(['status' => 'completed']);
        }

        return back()->with('success', 'Session marked as done.');
    }

    private function authorizeOwner(Request $request, TreatmentPlan $plan): void
    {
        if ($plan->dentist_id !== $request->user()->id) {
            abort(403, 'Only the dentist who created this plan can change it.');
        }
    }
}
