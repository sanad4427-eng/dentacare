@extends('layouts.app')

@section('title', 'Reports')

@section('content')
<h1>Reports</h1>

<form method="GET" class="toolbar no-print">
    <label>From <input type="date" name="from" value="{{ $from }}"></label>
    <label>To <input type="date" name="to" value="{{ $to }}"></label>
    <button class="btn secondary">Show</button>
    <button type="button" class="btn secondary" onclick="window.print()">Print</button>
</form>
@error('to')<div class="alert error">{{ $message }}</div>@enderror

<p class="muted">Period: {{ $from }} to {{ $to }}</p>

<div class="stats">
    <div class="stat"><span class="muted">Billed (treatments)</span><strong>{{ number_format($billed, 2) }} LYD</strong></div>
    <div class="stat"><span class="muted">Received (payments)</span><strong>{{ number_format($received, 2) }} LYD</strong></div>
    <div class="stat"><span class="muted">Still owed by patients</span><strong>{{ number_format($outstanding, 2) }} LYD</strong></div>
    <div class="stat"><span class="muted">New patients</span><strong>{{ $newPatients }}</strong></div>
</div>

<div class="card">
    <h2 style="margin-top:0;font-size:18px">Appointments</h2>
    <table>
        <thead><tr><th>Booked</th><th>Done</th><th>Cancelled</th><th>Total</th></tr></thead>
        <tbody>
            <tr>
                <td>{{ $appointmentsByStatus['booked'] ?? 0 }}</td>
                <td>{{ $appointmentsByStatus['done'] ?? 0 }}</td>
                <td>{{ $appointmentsByStatus['cancelled'] ?? 0 }}</td>
                <td>{{ $appointmentsByStatus->sum() }}</td>
            </tr>
        </tbody>
    </table>
</div>

<div class="card">
    <h2 style="margin-top:0;font-size:18px">Dentists</h2>
    <table>
        <thead><tr><th>Dentist</th><th>Appointments done</th><th>Cancelled</th><th>Treatments</th><th>Value</th></tr></thead>
        <tbody>
        @forelse ($dentists as $dentist)
            <tr>
                <td>{{ $dentist->name }}</td>
                <td>{{ $dentist->done_appointments }}</td>
                <td>{{ $dentist->cancelled_appointments }}</td>
                <td>{{ $dentist->treatments }}</td>
                <td>{{ number_format($dentist->treatments_value, 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">No dentists.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="grid-2">
    <div class="card">
        <h2 style="margin-top:0;font-size:18px">Most used services</h2>
        <table>
            <thead><tr><th>Service</th><th>Times</th><th>Value</th></tr></thead>
            <tbody>
            @forelse ($topServices as $row)
                <tr><td>{{ $row->name }}</td><td>{{ $row->times }}</td><td>{{ number_format($row->value, 2) }}</td></tr>
            @empty
                <tr><td colspan="3" class="muted">No treatments in this period.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2 style="margin-top:0;font-size:18px">Payments by receptionist</h2>
        <table>
            <thead><tr><th>Receptionist</th><th>Payments</th><th>Total</th></tr></thead>
            <tbody>
            @forelse ($paymentsByReceptionist as $row)
                <tr><td>{{ $row->name }}</td><td>{{ $row->payments }}</td><td>{{ number_format($row->total, 2) }}</td></tr>
            @empty
                <tr><td colspan="3" class="muted">No payments in this period.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
