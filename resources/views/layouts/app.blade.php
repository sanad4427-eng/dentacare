{{-- Main layout: every page after login uses this (with @extends('layouts.app')). --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'DentaCare') — DentaCare</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@auth
    <header class="topbar">
        <a href="{{ route('dashboard') }}" class="brand">🦷 DentaCare</a>

        {{-- The menu shows only the links this role may open. --}}
        @php
            // Number shown next to "Reminders": patients to call today (or earlier).
            $dueReminders = auth()->user()->hasRole('admin', 'receptionist')
                ? \App\Models\Reminder::where('status', 'pending')
                    ->whereDate('remind_date', '<=', now()->toDateString())
                    ->whereHas('appointment', fn ($q) => $q->where('status', 'booked'))
                    ->count()
                : 0;
        @endphp
        <nav>
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">Dashboard</a>

            @if (auth()->user()->hasRole('admin', 'receptionist'))
                @if (Route::has('patients.index'))
                    <a href="{{ route('patients.index') }}" class="{{ request()->routeIs('patients.*') ? 'active' : '' }}">Patients</a>
                @endif
                @if (Route::has('appointments.index'))
                    <a href="{{ route('appointments.index') }}" class="{{ request()->routeIs('appointments.*') ? 'active' : '' }}">Appointments</a>
                @endif
                @if (Route::has('invoices.index'))
                    <a href="{{ route('invoices.index') }}" class="{{ request()->routeIs('invoices.*') ? 'active' : '' }}">Invoices</a>
                @endif
                @if (Route::has('reminders.index'))
                    <a href="{{ route('reminders.index') }}" class="{{ request()->routeIs('reminders.*') ? 'active' : '' }}">Reminders
                        @if ($dueReminders > 0)<span class="badge red">{{ $dueReminders }}</span>@endif
                    </a>
                @endif
            @endif

            @if (auth()->user()->isDentist() && Route::has('appointments.index'))
                <a href="{{ route('appointments.index') }}" class="{{ request()->routeIs('appointments.*') ? 'active' : '' }}">My appointments</a>
            @endif

            @if (auth()->user()->isAdmin())
                <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">Users</a>
                @if (Route::has('admin.services.index'))
                    <a href="{{ route('admin.services.index') }}" class="{{ request()->routeIs('admin.services.*') ? 'active' : '' }}">Services</a>
                @endif
                @if (Route::has('admin.working-hours.index'))
                    <a href="{{ route('admin.working-hours.index') }}" class="{{ request()->routeIs('admin.working-hours.*') ? 'active' : '' }}">Working hours</a>
                @endif
                @if (Route::has('admin.reports.index'))
                    <a href="{{ route('admin.reports.index') }}" class="{{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">Reports</a>
                @endif
            @endif
        </nav>

        <div class="user">
            <span>{{ auth()->user()->name }} <span class="badge">{{ auth()->user()->role }}</span></span>
            <form method="POST" action="{{ route('logout') }}" class="inline">
                @csrf
                <button type="submit" class="btn link">Log out</button>
            </form>
        </div>
    </header>
@endauth

<main class="container">
    {{-- Flash messages set with ->with('success', '...') in controllers --}}
    @if (session('success'))
        <div class="alert success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert error">{{ session('error') }}</div>
    @endif

    @yield('content')
</main>
</body>
</html>
