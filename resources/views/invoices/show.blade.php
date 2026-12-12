@extends('layouts.app')

@section('title', 'Invoice #'.$invoice->id)

@section('content')
<div class="toolbar" style="justify-content:space-between">
    <h1 style="margin:0">Invoice #{{ $invoice->id }} @include('invoices._status', ['status' => $invoice->status])</h1>
    <a href="{{ route('patients.show', $invoice->patient) }}" class="btn secondary">{{ $invoice->patient->full_name }}</a>
</div>

<div class="stats">
    <div class="stat"><span class="muted">Total</span><strong>{{ number_format($invoice->total_amount, 2) }} LYD</strong></div>
    <div class="stat"><span class="muted">Paid</span><strong>{{ number_format($invoice->paid_amount, 2) }} LYD</strong></div>
    <div class="stat"><span class="muted">Remaining</span><strong>{{ number_format($invoice->remaining_amount, 2) }} LYD</strong></div>
</div>

<div class="card">
    <h2 style="margin-top:0;font-size:18px">Treatments</h2>
    <table>
        <thead><tr><th>Date</th><th>Tooth</th><th>Service</th><th>Dentist</th><th>Price</th></tr></thead>
        <tbody>
        @forelse ($invoice->toothRecords as $record)
            <tr>
                <td>{{ $record->treated_at->format('Y-m-d') }}</td>
                <td>{{ $record->tooth_number ?? '—' }}</td>
                <td>{{ $record->service->name }}</td>
                <td>{{ $record->dentist->name }}</td>
                <td>{{ number_format($record->price, 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">No treatments on this invoice.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <h2 style="margin-top:0;font-size:18px">Payments</h2>
    <table>
        <thead><tr><th>Date</th><th>Amount</th><th>Received by</th></tr></thead>
        <tbody>
        @forelse ($invoice->payments as $payment)
            <tr>
                <td>{{ $payment->paid_at->format('Y-m-d H:i') }}</td>
                <td>{{ number_format($payment->amount, 2) }}</td>
                <td>{{ $payment->receptionist->name }}</td>
            </tr>
        @empty
            <tr><td colspan="3" class="muted">No payments yet.</td></tr>
        @endforelse
        </tbody>
    </table>

    @if ($invoice->remaining_amount > 0)
        <h3 style="font-size:16px">Record payment</h3>
        <form method="POST" action="{{ route('invoices.payments.store', $invoice) }}" class="toolbar">
            @csrf
            <input type="number" name="amount" step="0.01" min="0.01" max="{{ $invoice->remaining_amount }}" value="{{ old('amount', $invoice->remaining_amount) }}" required>
            <button class="btn">Save payment</button>
        </form>
        @error('amount')<span class="error">{{ $message }}</span>@enderror
    @endif
</div>
@endsection
