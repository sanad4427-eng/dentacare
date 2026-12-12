<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Invoices and payments — receptionist and admin.
 * Invoices are made automatically when a dentist adds a treatment.
 * Here the receptionist records the money the patient pays.
 */
class InvoiceController extends Controller
{
    /** GET /invoices — filter by status (unpaid / partial / paid). */
    public function index(Request $request): View
    {
        $invoices = Invoice::query()
            ->with('patient')
            ->withSum('payments', 'amount') // adds payments_sum_amount, one query for all rows
            ->where('total_amount', '>', 0)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('invoices.index', compact('invoices'));
    }

    /** GET /invoices/{invoice} */
    public function show(Invoice $invoice): View
    {
        $invoice->load(['patient', 'toothRecords.service', 'toothRecords.dentist', 'payments.receptionist']);

        return view('invoices.show', compact('invoice'));
    }

    /** POST /invoices/{invoice}/payments */
    public function addPayment(Request $request, Invoice $invoice): RedirectResponse
    {
        $remaining = $invoice->remaining_amount;

        $data = $request->validate([
            // More than 0, and not more than what is left to pay.
            'amount' => ['required', 'numeric', 'gt:0', 'max:'.$remaining],
        ], [
            'amount.max' => 'The amount cannot be more than the remaining '.number_format($remaining, 2).' LYD.',
        ]);

        DB::transaction(function () use ($invoice, $data, $request) {
            $invoice->payments()->create([
                'receptionist_id' => $request->user()->id,
                'amount' => $data['amount'],
                'paid_at' => now(),
            ]);

            $invoice->refreshStatus();
        });

        return back()->with('success', 'Payment recorded.');
    }
}
