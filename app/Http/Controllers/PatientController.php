<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Patient management.
 * - Admin and receptionist: list, search, add, edit.
 * - Dentist: can open a patient's file (show) to see the health history.
 */
class PatientController extends Controller
{
    /** GET /patients — list with search by name or phone. */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));

        $patients = Patient::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('phone', 'like', "%{$search}%")
                      ->orWhere('first_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%");
                });
            })
            ->orderBy('first_name')
            ->paginate(15)
            ->withQueryString();

        return view('patients.index', compact('patients', 'search'));
    }

    /** GET /patients/create */
    public function create(): View
    {
        return view('patients.create', ['patient' => new Patient()]);
    }

    /** POST /patients */
    public function store(Request $request): RedirectResponse
    {
        $patient = Patient::create($request->validate($this->rules()));

        return redirect()->route('patients.show', $patient)->with('success', 'Patient added.');
    }

    /** GET /patients/{patient} — the patient's file. */
    public function show(Patient $patient): View
    {
        // Load the appointments with their dentist and service (avoids many small queries).
        $appointments = $patient->appointments()
            ->with(['dentist', 'service'])
            ->orderByDesc('appointment_date')
            ->orderByDesc('start_time')
            ->get();

        // Dental chart: every treatment, newest first.
        $toothRecords = $patient->toothRecords()
            ->with(['service', 'dentist'])
            ->orderByDesc('treated_at')
            ->orderByDesc('id')
            ->get();

        // Teeth that already have a treatment, to colour them on the chart.
        $treatedTeeth = $toothRecords->pluck('tooth_number')->filter()->unique()->all();

        $plans = $patient->treatmentPlans()->with(['dentist', 'sessions'])->latest('id')->get();

        $invoices = $patient->invoices()
            ->withSum('payments', 'amount')
            ->where('total_amount', '>', 0)
            ->latest('id')
            ->get();

        $services = Service::where('is_active', true)->orderBy('name')->get();

        return view('patients.show', compact(
            'patient', 'appointments', 'toothRecords', 'treatedTeeth', 'plans', 'invoices', 'services'
        ));
    }

    /** GET /patients/{patient}/edit */
    public function edit(Patient $patient): View
    {
        return view('patients.edit', compact('patient'));
    }

    /** PUT /patients/{patient} */
    public function update(Request $request, Patient $patient): RedirectResponse
    {
        $patient->update($request->validate($this->rules($patient)));

        return redirect()->route('patients.show', $patient)->with('success', 'Patient updated.');
    }

    private function rules(?Patient $patient = null): array
    {
        return [
            'first_name' => ['required', 'string', 'max:50'],
            'last_name' => ['required', 'string', 'max:50'],
            // The phone number must be unique: two patients cannot share it.
            'phone' => ['required', 'string', 'max:20', Rule::unique('patients')->ignore($patient)],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'address' => ['nullable', 'string', 'max:255'],
            'chronic_diseases' => ['nullable', 'string', 'max:255'],
            'allergies' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
