{{--
    Dental chart (FDI numbering, as seen when facing the patient):
      upper row: 18 … 11 | 21 … 28
      lower row: 48 … 41 | 31 … 38
    Teeth with at least one treatment are coloured.
--}}
@php
    $upper = array_merge(range(18, 11), range(21, 28));
    $lower = array_merge(range(48, 41), range(31, 38));
    $isDentist = auth()->user()->isDentist();
@endphp

<div class="card">
    <h2 style="margin-top:0;font-size:18px">Dental chart</h2>

    <div class="tooth-chart">
        @foreach ([$upper, $lower] as $row)
            <div class="tooth-row">
                @foreach ($row as $tooth)
                    <span class="tooth {{ in_array($tooth, $treatedTeeth) ? 'treated' : '' }}" title="Tooth {{ $tooth }}">{{ $tooth }}</span>
                    @if ($loop->iteration === 8)<span class="tooth-gap"></span>@endif
                @endforeach
            </div>
        @endforeach
        <p class="muted" style="margin:6px 0 0">Coloured teeth have a recorded treatment.</p>
    </div>

    <table>
        <thead><tr><th>Date</th><th>Tooth</th><th>Service</th><th>Diagnosis</th><th>Dentist</th><th>Price</th>@if ($isDentist)<th></th>@endif</tr></thead>
        <tbody>
        @forelse ($toothRecords as $record)
            <tr>
                <td>{{ $record->treated_at->format('Y-m-d') }}</td>
                <td>{{ $record->tooth_number ?? '—' }}</td>
                <td>{{ $record->service->name }}</td>
                <td>{{ $record->diagnosis }}@if ($record->notes)<br><span class="muted">{{ $record->notes }}</span>@endif</td>
                <td>{{ $record->dentist->name }}</td>
                <td>{{ number_format($record->price, 2) }}</td>
                @if ($isDentist)
                    <td>
                        @if ($record->dentist_id === auth()->id())
                            <form method="POST" action="{{ route('tooth-records.destroy', $record) }}" class="inline" onsubmit="return confirm('Remove this record?')">
                                @csrf @method('DELETE')
                                <button class="btn small danger">Remove</button>
                            </form>
                        @endif
                    </td>
                @endif
            </tr>
        @empty
            <tr><td colspan="7" class="muted">No treatments recorded yet.</td></tr>
        @endforelse
        </tbody>
    </table>

    {{-- Only dentists add treatments. --}}
    @if ($isDentist)
        <h3 style="font-size:16px">Add treatment</h3>
        <form method="POST" action="{{ route('tooth-records.store', $patient) }}">
            @csrf
            <div class="grid-2">
                <label>Service
                    <select name="service_id" required>
                        <option value="">— choose —</option>
                        @foreach ($services as $service)
                            <option value="{{ $service->id }}" @selected(old('service_id') == $service->id)>{{ $service->name }} ({{ number_format($service->price, 2) }} LYD)</option>
                        @endforeach
                    </select>
                    @error('service_id')<span class="error">{{ $message }}</span>@enderror
                </label>
                <label>Tooth number (leave empty for the whole mouth)
                    <input type="number" name="tooth_number" value="{{ old('tooth_number') }}" min="11" max="48">
                    @error('tooth_number')<span class="error">{{ $message }}</span>@enderror
                </label>
                <label>Diagnosis
                    <input type="text" name="diagnosis" value="{{ old('diagnosis') }}" required maxlength="255">
                    @error('diagnosis')<span class="error">{{ $message }}</span>@enderror
                </label>
                <label>Date
                    <input type="date" name="treated_at" value="{{ old('treated_at', now()->toDateString()) }}" required>
                    @error('treated_at')<span class="error">{{ $message }}</span>@enderror
                </label>
                <label>Visit (optional)
                    <select name="appointment_id">
                        <option value="">—</option>
                        @foreach ($appointments->where('status', '!=', 'cancelled') as $appointment)
                            <option value="{{ $appointment->id }}" @selected(old('appointment_id') == $appointment->id)>{{ $appointment->appointment_date }} {{ substr($appointment->start_time, 0, 5) }} — {{ $appointment->service->name }}</option>
                        @endforeach
                    </select>
                    @error('appointment_id')<span class="error">{{ $message }}</span>@enderror
                </label>
                <label>Notes
                    <input type="text" name="notes" value="{{ old('notes') }}">
                </label>
            </div>
            <button type="submit" class="btn">Save treatment</button>
        </form>
    @endif
</div>
