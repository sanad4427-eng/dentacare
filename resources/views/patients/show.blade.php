@extends('layouts.app')

@section('title', $patient->full_name)

@section('content')
<div class="toolbar" style="justify-content:space-between">
    <h1 style="margin:0">{{ $patient->full_name }}</h1>
    @if (auth()->user()->hasRole('admin', 'receptionist'))
        <div>
            <a href="{{ route('appointments.create', ['patient_id' => $patient->id]) }}" class="btn">Book appointment</a>
            <a href="{{ route('patients.edit', $patient) }}" class="btn secondary">Edit</a>
        </div>
    @endif
</div>

{{-- Personal information and health history --}}
<div class="card">
    <div class="grid-2">
        <p><strong>Phone:</strong> {{ $patient->phone }}</p>
        <p><strong>Date of birth:</strong> {{ $patient->date_of_birth->format('d M Y') }} ({{ $patient->date_of_birth->age }} years)</p>
        <p><strong>Gender:</strong> {{ ucfirst($patient->gender) }}</p>
        <p><strong>Address:</strong> {{ $patient->address ?: '—' }}</p>
        <p><strong>Chronic diseases:</strong> {{ $patient->chronic_diseases ?: '—' }}</p>
        <p><strong>Allergies:</strong>
            @if ($patient->allergies)
                <span class="badge red">{{ $patient->allergies }}</span>
            @else
                —
            @endif
        </p>
    </div>
    @if ($patient->notes)
        <p><strong>Notes:</strong> {{ $patient->notes }}</p>
    @endif
</div>

{{-- Appointment history --}}
<div class="card">
    <h2 style="margin-top:0;font-size:18px">Appointments</h2>
    <table>
        <thead><tr><th>Date</th><th>Time</th><th>Dentist</th><th>Service</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($appointments as $appointment)
            <tr>
                <td>{{ $appointment->appointment_date }}</td>
                <td>{{ substr($appointment->start_time, 0, 5) }} – {{ substr($appointment->end_time, 0, 5) }}</td>
                <td>{{ $appointment->dentist->name }}</td>
                <td>{{ $appointment->service->name }}</td>
                <td>@include('appointments._status', ['status' => $appointment->status])</td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">No appointments yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

@include('patients._dental_chart')
@include('patients._treatment_plans')
@include('patients._invoices')
@endsection
