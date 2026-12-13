<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\ToothRecord;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Reports for the admin, for a period (from – to). The default period is the current month.
 */
class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = Carbon::parse($request->input('from', now()->startOfMonth()))->toDateString();
        $to = Carbon::parse($request->input('to', now()->endOfMonth()))->toDateString();

        // 1) Appointments in the period, counted by status.
        $appointmentsByStatus = Appointment::whereBetween('appointment_date', [$from, $to])
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        // 2) Work of each dentist: appointments done and treatments recorded.
        $dentists = User::where('role', User::ROLE_DENTIST)
            ->withCount([
                'dentistAppointments as done_appointments' => fn ($q) => $q
                    ->where('status', Appointment::STATUS_DONE)
                    ->whereBetween('appointment_date', [$from, $to]),
                'dentistAppointments as cancelled_appointments' => fn ($q) => $q
                    ->where('status', Appointment::STATUS_CANCELLED)
                    ->whereBetween('appointment_date', [$from, $to]),
            ])
            ->orderBy('name')
            ->get()
            ->each(function (User $dentist) use ($from, $to) {
                $records = ToothRecord::where('dentist_id', $dentist->id)->whereBetween('treated_at', [$from, $to]);
                $dentist->treatments = (clone $records)->count();
                $dentist->treatments_value = (float) (clone $records)->sum('price');
            });

        // 3) Most used services (by the treatments recorded).
        $topServices = ToothRecord::query()
            ->join('services', 'services.id', '=', 'tooth_records.service_id')
            ->whereBetween('tooth_records.treated_at', [$from, $to])
            ->groupBy('services.id', 'services.name')
            ->select('services.name', DB::raw('COUNT(*) as times'), DB::raw('SUM(tooth_records.price) as value'))
            ->orderByDesc('times')
            ->limit(10)
            ->get();

        // 4) Money: what was billed, what was received, and what patients still owe (all time).
        $billed = (float) ToothRecord::whereBetween('treated_at', [$from, $to])->sum('price');
        $received = (float) Payment::whereBetween('paid_at', [$from.' 00:00:00', $to.' 23:59:59'])->sum('amount');
        $outstanding = (float) Invoice::where('status', '!=', 'paid')->sum('total_amount')
            - (float) Payment::whereHas('invoice', fn ($q) => $q->where('status', '!=', 'paid'))->sum('amount');

        // 5) Payments received by each receptionist.
        $paymentsByReceptionist = Payment::query()
            ->join('users', 'users.id', '=', 'payments.receptionist_id')
            ->whereBetween('payments.paid_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->groupBy('users.id', 'users.name')
            ->select('users.name', DB::raw('COUNT(*) as payments'), DB::raw('SUM(payments.amount) as total'))
            ->orderByDesc('total')
            ->get();

        $newPatients = Patient::whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59'])->count();

        return view('reports.index', compact(
            'from', 'to', 'appointmentsByStatus', 'dentists', 'topServices',
            'billed', 'received', 'outstanding', 'paymentsByReceptionist', 'newPatients'
        ));
    }
}
