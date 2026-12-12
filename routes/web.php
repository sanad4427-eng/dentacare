<?php

use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WorkingHourController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PatientController;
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
    });
});
