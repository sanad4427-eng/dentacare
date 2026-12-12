@extends('layouts.app')

@section('title', 'Patients')

@section('content')
<div class="toolbar" style="justify-content:space-between">
    <h1 style="margin:0">Patients</h1>
    <a href="{{ route('patients.create') }}" class="btn">+ Add patient</a>
</div>

<div class="card">
    <form method="GET" class="toolbar">
        <input type="text" name="search" value="{{ $search }}" placeholder="Search by name or phone" style="width:300px">
        <button class="btn secondary">Search</button>
        @if ($search !== '')
            <a href="{{ route('patients.index') }}" class="muted">Clear</a>
        @endif
    </form>

    <table>
        <thead>
            <tr><th>Name</th><th>Phone</th><th>Age</th><th>Gender</th><th>Allergies</th><th></th></tr>
        </thead>
        <tbody>
        @forelse ($patients as $patient)
            <tr>
                <td><a href="{{ route('patients.show', $patient) }}">{{ $patient->full_name }}</a></td>
                <td>{{ $patient->phone }}</td>
                <td>{{ $patient->date_of_birth->age }}</td>
                <td>{{ ucfirst($patient->gender) }}</td>
                <td>
                    @if ($patient->allergies)
                        <span class="badge red">{{ $patient->allergies }}</span>
                    @endif
                </td>
                <td style="white-space:nowrap">
                    <a href="{{ route('appointments.create', ['patient_id' => $patient->id]) }}" class="btn small">Book</a>
                    <a href="{{ route('patients.edit', $patient) }}" class="btn small secondary">Edit</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">No patients found.</td></tr>
        @endforelse
        </tbody>
    </table>

    {{ $patients->links() }}
</div>
@endsection
