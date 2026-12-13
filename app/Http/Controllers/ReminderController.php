<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Reminder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Reminders for the receptionist.
 * Each booked appointment has a reminder dated one day before it.
 * The receptionist calls the patient, then marks the reminder as done.
 * (The system does not send SMS; the reminder lives inside the system.)
 */
class ReminderController extends Controller
{
    /** GET /reminders?show=due|upcoming|done */
    public function index(Request $request): View
    {
        $show = $request->input('show', 'due');
        $today = now()->toDateString();

        $reminders = Reminder::query()
            ->with(['appointment.patient', 'appointment.dentist', 'appointment.service', 'doneBy'])
            // Only reminders of appointments that are still booked.
            ->whereHas('appointment', fn ($q) => $q->where('status', Appointment::STATUS_BOOKED))
            ->when($show === 'due', fn ($q) => $q->where('status', 'pending')->whereDate('remind_date', '<=', $today))
            ->when($show === 'upcoming', fn ($q) => $q->where('status', 'pending')->whereDate('remind_date', '>', $today))
            ->when($show === 'done', fn ($q) => $q->where('status', 'done'))
            ->orderBy('remind_date', $show === 'done' ? 'desc' : 'asc')
            ->paginate(25)
            ->withQueryString();

        return view('reminders.index', compact('reminders', 'show'));
    }

    /** PATCH /reminders/{reminder}/done — the patient was called. */
    public function done(Request $request, Reminder $reminder): RedirectResponse
    {
        if ($reminder->status === 'done') {
            return back()->with('error', 'This reminder is already done.');
        }

        $reminder->update([
            'status' => 'done',
            'done_by' => $request->user()->id,
            'done_at' => now(),
        ]);

        return back()->with('success', 'Reminder marked as done.');
    }
}
