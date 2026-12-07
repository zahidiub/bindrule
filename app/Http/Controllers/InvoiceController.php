<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\ServiceCase;
use App\Services\BillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->hasPermission('billing.view'), 403);

        return view('invoices.index', [
            'invoices' => Invoice::query()->with('client')->latest()->paginate(20),
        ]);
    }

    public function show(Invoice $invoice): View
    {
        abort_unless(auth()->user()->hasPermission('billing.view'), 403);
        $invoice->load(['client', 'serviceCase.service', 'receipts.receiver', 'creditNotes.authorizer']);

        return view('invoices.show', ['invoice' => $invoice]);
    }

    public function store(Request $request, ServiceCase $serviceCase, BillingService $billing): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('billing.invoice'), 403);
        $invoice = $billing->issue($serviceCase, $request->user());

        return redirect()->route('invoices.show', $invoice)->with('status', 'Invoice issued.');
    }

    public function receive(Request $request, Invoice $invoice, BillingService $billing): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('billing.receive'), 403);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', 'in:cash,bank,cheque,online'],
            'reference' => ['nullable', 'string', 'max:120'],
            'received_on' => ['required', 'date'],
        ]);

        $billing->receive($invoice, $request->user(), (string) $data['amount'], $data['method'], $data['reference'] ?? null, $data['received_on']);

        return back()->with('status', 'Receipt recorded. Employee credit was not changed.');
    }

    public function credit(Request $request, Invoice $invoice, BillingService $billing): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('billing.refund'), 403);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $billing->credit($invoice, $request->user(), (string) $data['amount'], $data['reason']);

        return back()->with('status', 'Credit note recorded. The original invoice remains.');
    }
}
