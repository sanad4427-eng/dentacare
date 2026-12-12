{{-- Shared fields for "Book appointment" and "Edit appointment". --}}
<div class="grid-2">
    <div>
        <label for="patient_id">Patient</label>
        <select id="patient_id" name="patient_id" required>
            <option value="">— choose —</option>
            @foreach ($patients as $patient)
                <option value="{{ $patient->id }}" @selected(old('patient_id', $appointment->patient_id) == $patient->id)>
                    {{ $patient->full_name }} ({{ $patient->phone }})
                </option>
            @endforeach
        </select>
        @error('patient_id') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div>
        <label for="service_id">Service</label>
        <select id="service_id" name="service_id" required>
            <option value="">— choose —</option>
            @foreach ($services as $service)
                <option value="{{ $service->id }}" @selected(old('service_id', $appointment->service_id) == $service->id)>
                    {{ $service->name }} — {{ $service->price }} LYD
                </option>
            @endforeach
        </select>
        @error('service_id') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div>
        <label for="dentist_id">Dentist</label>
        <select id="dentist_id" name="dentist_id" required>
            <option value="">— choose —</option>
            @foreach ($dentists as $dentist)
                <option value="{{ $dentist->id }}" @selected(old('dentist_id', $appointment->dentist_id) == $dentist->id)>
                    {{ $dentist->name }}
                </option>
            @endforeach
        </select>
        @error('dentist_id') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div>
        <label for="appointment_date">Date</label>
        <input type="date" id="appointment_date" name="appointment_date" value="{{ old('appointment_date', $appointment->appointment_date) }}" required>
        @error('appointment_date') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div>
        <label for="start_time">Start time</label>
        <input type="time" id="start_time" name="start_time" value="{{ old('start_time', $appointment->start_time ? substr($appointment->start_time, 0, 5) : '') }}" required>
        @error('start_time') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div>
        <label for="end_time">End time</label>
        <input type="time" id="end_time" name="end_time" value="{{ old('end_time', $appointment->end_time ? substr($appointment->end_time, 0, 5) : '') }}" required>
        @error('end_time') <div class="error">{{ $message }}</div> @enderror
    </div>
</div>

{{-- Help for the receptionist: when does each dentist work? --}}
<div class="card" style="margin-top:16px;background:#f9fafb">
    <strong>Working hours</strong>
    @foreach ($dentists as $dentist)
        <div class="muted">
            {{ $dentist->name }}:
            @forelse ($dentist->workingHours as $hours)
                {{ substr($hours->day_name, 0, 3) }} {{ substr($hours->start_time, 0, 5) }}–{{ substr($hours->end_time, 0, 5) }}@if (! $loop->last), @endif
            @empty
                no working hours set
            @endforelse
        </div>
    @endforeach
</div>

<div style="margin-top:20px">
    <button type="submit" class="btn">Save</button>
    <a href="{{ route('appointments.index') }}" class="btn secondary">Back</a>
</div>
