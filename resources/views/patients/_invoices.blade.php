{{-- The patient's invoices. Receptionists open an invoice to record a payment. --}}
<div class="card">
    <h2 style="margin-top:0;font-size:18px">Invoices</h2>
    <table>
        <thead><tr><th>No.</th><th>Date</th><th>Total</th><th>Paid</th><th>Remaining</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($invoices as $invoice)
            @php $paid = (float) $invoice->payments_sum_amount; @endphp
            <tr>
                <td>#{{ $invoice->id }}</td>
                <td>{{ $invoice->created_at->format('Y-m-d') }}</td>
                <td>{{ number_format($invoice->total_amount, 2) }}</td>
                <td>{{ number_format($paid, 2) }}</td>
                <td>{{ number_format($invoice->total_amount - $paid, 2) }}</td>
                <td>@include('invoices._status', ['status' => $invoice->status])</td>
                <td>
                    @if (auth()->user()->hasRole('admin', 'receptionist'))
                        <a href="{{ route('invoices.show', $invoice) }}" class="btn small secondary">Open</a>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">No invoices yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
