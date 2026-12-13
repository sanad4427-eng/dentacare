<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Reminder;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The first page after login. Each role sees numbers that matter to it.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $today = now()->toDateString();

        $stats = [];

        if ($user->isAdmin()) {
            $stats = [
                'Active staff' => User::where('is_active', true)->count(),
                'Patients' => Patient::count(),
                "Today's appointments" => Appointment::whereDate('appointment_date', $today)
                    ->where('status', '!=', Appointment::STATUS_CANCELLED)->count(),
            ];
        } elseif ($user->isDentist()) {
            $stats = [
                'My appointments today' => $user->dentistAppointments()
                    ->whereDate('appointment_date', $today)
                    ->where('status', Appointment::STATUS_BOOKED)->count(),
                'My upcoming appointments' => $user->dentistAppointments()
                    ->whereDate('appointment_date', '>', $today)
                    ->where('status', Appointment::STATUS_BOOKED)->count(),
            ];
        } else { // receptionist
            $stats = [
                "Today's appointments" => Appointment::whereDate('appointment_date', $today)
                    ->where('status', Appointment::STATUS_BOOKED)->count(),
                'Reminders to call' => Reminder::where('status', 'pending')
                    ->whereDate('remind_date', '<=', $today)
                    ->whereHas('appointment', fn ($q) => $q->where('status', Appointment::STATUS_BOOKED))
                    ->count(),
                'Patients' => Patient::count(),
            ];
        }

        return view('dashboard', compact('stats'));
    }
}
