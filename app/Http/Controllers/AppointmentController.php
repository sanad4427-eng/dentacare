<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Service;
use App\Models\User;
use App\Models\WorkingHour;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Appointments.
 * - Receptionist and admin: book, edit, cancel, mark done.
 * - Dentist: sees ONLY his/her own appointments and can mark them done.
 *
 * Booking rules:
 *   1) The time must be inside the dentist's working hours.
 *   2) The dentist must not have another active appointment at that time.
 *   3) The database also refuses double booking (unique index), as a last guard.
 *   4) Every new appointment gets an in-system reminder one day before it.
 */
class AppointmentController extends Controller
{
    /** GET /appointments — list with filters (date, dentist, status). */
    public function index(Request $request): View
    {
        $user = $request->user();
        $date = $request->query('date', now()->toDateString());

        // A wrong date in the address (e.g. ?date=abc) falls back to today.
        if ($date !== 'all' && strtotime((string) $date) === false) {
            $date = now()->toDateString();
        }

        $appointments = Appointment::query()
            ->with(['patient', 'dentist', 'service'])
            ->when($date !== 'all', fn ($q) => $q->where('appointment_date', Carbon::parse($date)->toDateString()))
            // A dentist only sees their own appointments, whatever the filter says.
            ->when($user->isDentist(), fn ($q) => $q->where('dentist_id', $user->id))
            ->when(! $user->isDentist() && $request->filled('dentist_id'), fn ($q) => $q->where('dentist_id', $request->dentist_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderBy('appointment_date')
            ->orderBy('start_time')
            ->paginate(20)
            ->withQueryString();

        $dentists = User::where('role', User::ROLE_DENTIST)->orderBy('name')->get();

        return view('appointments.index', compact('appointments', 'dentists', 'date'));
    }

    /** GET /appointments/create?patient_id=… */
    public function create(Request $request): View
    {
        $appointment = new Appointment([
            'patient_id' => $request->query('patient_id'),
            'appointment_date' => now()->addDay()->toDateString(),
        ]);

        return view('appointments.create', $this->formData($appointment));
    }

    /** POST /appointments */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateAndCheck($request);
        $data['receptionist_id'] = $request->user()->id; // who booked it
        $data['status'] = Appointment::STATUS_BOOKED;

        try {
            // A transaction: the appointment and its reminder are saved together, or not at all.
            $appointment = DB::transaction(function () use ($data) {
                $appointment = Appointment::create($data);

                $appointment->reminder()->create([
                    'remind_date' => Carbon::parse($data['appointment_date'])->subDay()->toDateString(),
                    'status' => 'pending',
                ]);

                return $appointment;
            });
        } catch (QueryException $e) {
            // Two people booked the same slot at the same second: the database refused the second one.
            throw ValidationException::withMessages(['start_time' => 'This time was just booked. Please choose another time.']);
        }

        return redirect()->route('appointments.index', ['date' => $appointment->appointment_date])
            ->with('success', 'Appointment booked.');
    }

    /** GET /appointments/{appointment}/edit */
    public function edit(Appointment $appointment): View|RedirectResponse
    {
        if (! $appointment->isBooked()) {
            return back()->with('error', 'Only booked appointments can be edited.');
        }

        return view('appointments.edit', $this->formData($appointment));
    }

    /** PUT /appointments/{appointment} */
    public function update(Request $request, Appointment $appointment): RedirectResponse
    {
        if (! $appointment->isBooked()) {
            return back()->with('error', 'Only booked appointments can be edited.');
        }

        $data = $this->validateAndCheck($request, $appointment);

        try {
            DB::transaction(function () use ($appointment, $data) {
                $appointment->update($data);
                // Move the reminder with the appointment.
                $appointment->reminder()->updateOrCreate([], [
                    'remind_date' => Carbon::parse($data['appointment_date'])->subDay()->toDateString(),
                    'status' => 'pending',
                    'done_by' => null,
                    'done_at' => null,
                ]);
            });
        } catch (QueryException $e) {
            throw ValidationException::withMessages(['start_time' => 'This time was just booked. Please choose another time.']);
        }

        return redirect()->route('appointments.index', ['date' => $appointment->appointment_date])
            ->with('success', 'Appointment updated.');
    }

    /** PATCH /appointments/{appointment}/cancel — the slot becomes free again. */
    public function cancel(Appointment $appointment): RedirectResponse
    {
        if (! $appointment->isBooked()) {
            return back()->with('error', 'Only booked appointments can be cancelled.');
        }

        DB::transaction(function () use ($appointment) {
            $appointment->update(['status' => Appointment::STATUS_CANCELLED]);
            $appointment->reminder()->delete(); // no need to call the patient any more
        });

        return back()->with('success', 'Appointment cancelled. The time is free again.');
    }

    /** PATCH /appointments/{appointment}/done — the visit happened. */
    public function done(Request $request, Appointment $appointment): RedirectResponse
    {
        $user = $request->user();

        // A dentist can only close their own appointments.
        if ($user->isDentist() && $appointment->dentist_id !== $user->id) {
            abort(403);
        }

        if (! $appointment->isBooked()) {
            return back()->with('error', 'This appointment is not booked.');
        }

        $appointment->update(['status' => Appointment::STATUS_DONE]);

        return back()->with('success', 'Appointment marked as done.');
    }

    // ------------------------------------------------------------------

    /** Validate the form, then apply the booking rules. Returns clean data. */
    private function validateAndCheck(Request $request, ?Appointment $current = null): array
    {
        $data = $request->validate([
            'patient_id' => ['required', 'exists:patients,id'],
            'dentist_id' => ['required', Rule::exists('users', 'id')->where('role', User::ROLE_DENTIST)->where('is_active', true)],
            'service_id' => ['required', Rule::exists('services', 'id')->where('is_active', true)],
            'appointment_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);

        // Rule 1: inside the dentist's working hours.
        if (! WorkingHour::covers($data['dentist_id'], $data['appointment_date'], $data['start_time'], $data['end_time'])) {
            throw ValidationException::withMessages([
                'start_time' => 'This time is outside the dentist\'s working hours.',
            ]);
        }

        // Rule 2: no overlap with another active appointment of the same dentist.
        if (Appointment::overlaps($data['dentist_id'], $data['appointment_date'], $data['start_time'], $data['end_time'], $current?->id)) {
            throw ValidationException::withMessages([
                'start_time' => 'The dentist already has an appointment at this time.',
            ]);
        }

        return $data;
    }

    /** Lists needed by the create/edit form. */
    private function formData(Appointment $appointment): array
    {
        return [
            'appointment' => $appointment,
            'patients' => Patient::orderBy('first_name')->get(),
            'dentists' => User::where('role', User::ROLE_DENTIST)->where('is_active', true)
                ->with(['workingHours' => fn ($q) => $q->orderBy('day_of_week')])->orderBy('name')->get(),
            'services' => Service::where('is_active', true)->orderBy('name')->get(),
        ];
    }
}
