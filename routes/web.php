<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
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

    // ----- Admin only: user management -----
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::patch('users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');
    });
});
