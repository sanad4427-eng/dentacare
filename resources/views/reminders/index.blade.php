@extends('layouts.app')

@section('title', 'Reminders')

@section('content')
<h1>Reminders</h1>
<p class="muted">Call each patient the day before the appointment, then press “Called”.</p>

<div class="toolbar">
    @foreach (['due' => 'To call now', 'upcoming' => 'Upcoming', 'done' => 'Done'] as $key => $label)
        <a href="{{ route('reminders.index', ['show' => $key]) }}" class="btn {{ $show === $key ? '' : 'secondary' }}">{{ $label }}</a>
    @endforeach
</div>

<div class="card">
    <table>
        <thead>
            <tr><th>Remind on</th><th>Patient</th><th>Phone</th><th>Appointment</th><th>Dentist</th><th>Service</th><th>{{ $show === 'done' ? 'Called by' : '' }}</th></tr>
        </thead>
        <tbody>
        @forelse ($reminders as $reminder)
            @php $appointment = $reminder->appointment; @endphp
            <tr>
                <td>
                    {{ $reminder->remind_date->format('Y-m-d') }}
                    @if ($reminder->status === 'pending' && $reminder->remind_date->isPast() && ! $reminder->remind_date->isToday())
                        <span class="badge red">late</span>
                    @endif
                </td>
                <td><a href="{{ route('patients.show', $appointment->patient) }}">{{ $appointment->patient->full_name }}</a></td>
                <td>{{ $appointment->patient->phone }}</td>
                <td>{{ $appointment->appointment_date }} {{ substr($appointment->start_time, 0, 5) }}</td>
                <td>{{ $appointment->dentist->name }}</td>
                <td>{{ $appointment->service->name }}</td>
                <td>
                    @if ($reminder->status === 'done')
                        {{ $reminder->doneBy?->name }} <span class="muted">{{ $reminder->done_at?->format('Y-m-d H:i') }}</span>
                    @else
                        <form method="POST" action="{{ route('reminders.done', $reminder) }}" class="inline">
                            @csrf @method('PATCH')
                            <button class="btn small">Called</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">Nothing here.</td></tr>
        @endforelse
        </tbody>
    </table>
    {{ $reminders->links() }}
</div>
@endsection
