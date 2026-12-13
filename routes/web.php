<?php

use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WorkingHourController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\ReminderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ToothRecordController;
use App\Http\Controllers\TreatmentPlanController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| DentaCare routes
|--------------------------------------------------------------------------
| guest      = only for people who are NOT logged in
| auth       = must be logged in
| role:xxx   = must have that role (app/Http/Middleware/EnsureUserHasRole.php)
*/

Route::redirect('/', '/dashboard');

// ----- Login / logout -----
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Every role has a dashboard.
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // ----- Admin + receptionist: patients and booking -----
    // (registered first, so "/patients/create" is not mistaken for "/patients/{patient}")
    Route::middleware('role:admin,receptionist')->group(function () {
        Route::resource('patients', PatientController::class)->only(['index', 'create', 'store', 'edit', 'update']);

        Route::resource('appointments', AppointmentController::class)->only(['create', 'store', 'edit', 'update']);
        Route::patch('appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])->name('appointments.cancel');

        // Invoices and payments
        Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
        Route::post('invoices/{invoice}/payments', [InvoiceController::class, 'addPayment'])->name('invoices.payments.store');

        // Reminders to call patients the day before their appointment
        Route::get('reminders', [ReminderController::class, 'index'])->name('reminders.index');
        Route::patch('reminders/{reminder}/done', [ReminderController::class, 'done'])->name('reminders.done');
    });

    // ----- Dentist only: dental chart and treatment plans -----
    Route::middleware('role:dentist')->group(function () {
        Route::post('patients/{patient}/tooth-records', [ToothRecordController::class, 'store'])->name('tooth-records.store');
        Route::delete('tooth-records/{toothRecord}', [ToothRecordController::class, 'destroy'])->name('tooth-records.destroy');

        Route::post('patients/{patient}/treatment-plans', [TreatmentPlanController::class, 'store'])->name('treatment-plans.store');
        Route::patch('treatment-plans/{plan}', [TreatmentPlanController::class, 'update'])->name('treatment-plans.update');
        Route::delete('treatment-plans/{plan}', [TreatmentPlanController::class, 'destroy'])->name('treatment-plans.destroy');
        Route::post('treatment-plans/{plan}/sessions', [TreatmentPlanController::class, 'addSession'])->name('treatment-sessions.store');
        Route::patch('treatment-sessions/{session}/done', [TreatmentPlanController::class, 'sessionDone'])->name('treatment-sessions.done');
    });

    // ----- All roles (dentists see only their own appointments) -----
    Route::middleware('role:admin,receptionist,dentist')->group(function () {
        Route::get('patients/{patient}', [PatientController::class, 'show'])->name('patients.show');
        Route::get('appointments', [AppointmentController::class, 'index'])->name('appointments.index');
        Route::patch('appointments/{appointment}/done', [AppointmentController::class, 'done'])->name('appointments.done');
    });

    // ----- Admin only -----
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::patch('users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');

        Route::resource('services', ServiceController::class)->except(['show', 'destroy']);

        Route::get('working-hours', [WorkingHourController::class, 'index'])->name('working-hours.index');
        Route::post('working-hours', [WorkingHourController::class, 'store'])->name('working-hours.store');
        Route::delete('working-hours/{workingHour}', [WorkingHourController::class, 'destroy'])->name('working-hours.destroy');

        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    });
});
