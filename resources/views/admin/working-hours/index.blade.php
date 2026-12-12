@extends('layouts.app')

@section('title', 'Working hours')

@section('content')
<h1>Dentists' working hours</h1>

{{-- Add or change one day (saving an existing day replaces its hours) --}}
<div class="card">
    <form method="POST" action="{{ route('admin.working-hours.store') }}" class="toolbar">
        @csrf
        <div>
            <label for="dentist_id" style="margin-top:0">Dentist</label>
            <select id="dentist_id" name="dentist_id" required>
                @foreach ($dentists as $dentist)
                    <option value="{{ $dentist->id }}" @selected(old('dentist_id') == $dentist->id)>{{ $dentist->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="day_of_week" style="margin-top:0">Day</label>
            <select id="day_of_week" name="day_of_week" required>
                @foreach (\App\Models\WorkingHour::DAYS as $number => $day)
                    <option value="{{ $number }}" @selected(old('day_of_week') == $number)>{{ $day }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="start_time" style="margin-top:0">From</label>
            <input type="time" id="start_time" name="start_time" value="{{ old('start_time', '09:00') }}" required>
        </div>
        <div>
            <label for="end_time" style="margin-top:0">To</label>
            <input type="time" id="end_time" name="end_time" value="{{ old('end_time', '15:00') }}" required>
        </div>
        <button class="btn">Save day</button>
    </form>
    @error('end_time') <div class="error">{{ $message }}</div> @enderror
    @error('dentist_id') <div class="error">{{ $message }}</div> @enderror
</div>

@foreach ($dentists as $dentist)
    <div class="card">
        <h2 style="margin-top:0;font-size:18px">{{ $dentist->name }} <span class="muted">{{ $dentist->specialty }}</span></h2>
        <table>
            <thead><tr><th>Day</th><th>From</th><th>To</th><th></th></tr></thead>
            <tbody>
            @forelse ($dentist->workingHours as $hours)
                <tr>
                    <td>{{ $hours->day_name }}</td>
                    <td>{{ substr($hours->start_time, 0, 5) }}</td>
                    <td>{{ substr($hours->end_time, 0, 5) }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.working-hours.destroy', $hours) }}" class="inline">
                            @csrf @method('DELETE')
                            <button class="btn small danger">Remove</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">No working hours yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endforeach
@endsection
