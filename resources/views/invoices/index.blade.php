@extends('layouts.app')

@section('title', 'Invoices')

@section('content')
<h1>Invoices</h1>

<form method="GET" class="toolbar">
    <select name="status">
        <option value="">All statuses</option>
        @foreach (['unpaid', 'partial', 'paid'] as $status)
            <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
        @endforeach
    </select>
    <button class="btn secondary">Filter</button>
</form>

<div class="card">
    <table>
        <thead><tr><th>No.</th><th>Patient</th><th>Date</th><th>Total</th><th>Paid</th><th>Remaining</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($invoices as $invoice)
            @php $paid = (float) $invoice->payments_sum_amount; @endphp
            <tr>
                <td>#{{ $invoice->id }}</td>
                <td><a href="{{ route('patients.show', $invoice->patient) }}">{{ $invoice->patient->full_name }}</a></td>
                <td>{{ $invoice->created_at->format('Y-m-d') }}</td>
                <td>{{ number_format($invoice->total_amount, 2) }}</td>
                <td>{{ number_format($paid, 2) }}</td>
                <td>{{ number_format($invoice->total_amount - $paid, 2) }}</td>
                <td>@include('invoices._status', ['status' => $invoice->status])</td>
                <td><a href="{{ route('invoices.show', $invoice) }}" class="btn small secondary">Open</a></td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted">No invoices.</td></tr>
        @endforelse
        </tbody>
    </table>
    {{ $invoices->links() }}
</div>
@endsection
