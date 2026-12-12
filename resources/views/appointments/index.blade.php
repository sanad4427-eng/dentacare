@extends('layouts.app')

@section('title', 'Appointments')

@section('content')
<div class="toolbar" style="justify-content:space-between">
    <h1 style="margin:0">{{ auth()->user()->isDentist() ? 'My appointments' : 'Appointments' }}</h1>
    @if (auth()->user()->hasRole('admin', 'receptionist'))
        <a href="{{ route('appointments.create') }}" class="btn">+ Book appointment</a>
    @endif
</div>

<div class="card">
    <form method="GET" class="toolbar">
        <div>
            <label for="date" style="margin-top:0">Date</label>
            <input type="date" id="date" name="date" value="{{ $date === 'all' ? '' : $date }}">
        </div>
        @unless (auth()->user()->isDentist())
            <div>
                <label for="dentist_id" style="margin-top:0">Dentist</label>
                <select id="dentist_id" name="dentist_id">
                    <option value="">All dentists</option>
                    @foreach ($dentists as $dentist)
                        <option value="{{ $dentist->id }}" @selected(request('dentist_id') == $dentist->id)>{{ $dentist->name }}</option>
                    @endforeach
                </select>
            </div>
        @endunless
        <div>
            <label for="status" style="margin-top:0">Status</label>
            <select id="status" name="status">
                <option value="">All</option>
                @foreach (['booked', 'done', 'cancelled'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn secondary">Show</button>
        <a href="{{ route('appointments.index', ['date' => 'all']) }}" class="muted">All dates</a>
    </form>

    <table>
        <thead>
            <tr><th>Date</th><th>Time</th><th>Patient</th><th>Dentist</th><th>Service</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
        @forelse ($appointments as $appointment)
            <tr>
                <td>{{ $appointment->appointment_date }}</td>
                <td>{{ substr($appointment->start_time, 0, 5) }} – {{ substr($appointment->end_time, 0, 5) }}</td>
                <td><a href="{{ route('patients.show', $appointment->patient) }}">{{ $appointment->patient->full_name }}</a></td>
                <td>{{ $appointment->dentist->name }}</td>
                <td>{{ $appointment->service->name }}</td>
                <td>@include('appointments._status', ['status' => $appointment->status])</td>
                <td style="white-space:nowrap">
                    @if ($appointment->isBooked())
                        <form method="POST" action="{{ route('appointments.done', $appointment) }}" class="inline">
                            @csrf @method('PATCH')
                            <button class="btn small">Done</button>
                        </form>
                        @if (auth()->user()->hasRole('admin', 'receptionist'))
                            <a href="{{ route('appointments.edit', $appointment) }}" class="btn small secondary">Edit</a>
                            <form method="POST" action="{{ route('appointments.cancel', $appointment) }}" class="inline"
                                  onsubmit="return confirm('Cancel this appointment?')">
                                @csrf @method('PATCH')
                                <button class="btn small danger">Cancel</button>
                            </form>
                        @endif
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">No appointments for this filter.</td></tr>
        @endforelse
        </tbody>
    </table>

    {{ $appointments->links() }}
</div>
@endsection
