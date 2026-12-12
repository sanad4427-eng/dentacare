<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WorkingHour;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Dentists' working hours — admin only.
 * One row per dentist per day. Saving a day that already exists
 * replaces its hours (updateOrCreate).
 */
class WorkingHourController extends Controller
{
    public function index(): View
    {
        $dentists = User::where('role', User::ROLE_DENTIST)
            ->with(['workingHours' => fn ($q) => $q->orderBy('day_of_week')])
            ->orderBy('name')
            ->get();

        return view('admin.working-hours.index', compact('dentists'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'dentist_id' => ['required', Rule::exists('users', 'id')->where('role', User::ROLE_DENTIST)],
            'day_of_week' => ['required', 'integer', 'between:0,6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);

        WorkingHour::updateOrCreate(
            ['dentist_id' => $data['dentist_id'], 'day_of_week' => $data['day_of_week']],
            ['start_time' => $data['start_time'], 'end_time' => $data['end_time']],
        );

        return back()->with('success', 'Working hours saved.');
    }

    public function destroy(WorkingHour $workingHour): RedirectResponse
    {
        $workingHour->delete();

        return back()->with('success', 'Day removed.');
    }
}
