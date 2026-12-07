<x-app-layout :title="$invoice->invoice_no" eyebrow="Invoice">
    <div class="panel">
        <p>{{ $invoice->client->legal_name }} · {{ $invoice->client->client_no }}</p>
        <p class="mt-2">Standard fee {{ \App\Support\Money::format($invoice->standard_fee) }}</p>
        <p>Discount {{ \App\Support\Money::format($invoice->discount_amount) }}</p>
        <p>Net charge {{ \App\Support\Money::format($invoice->net_charge) }}</p>
        <p>Collected {{ \App\Support\Money::format($invoice->amount_paid) }}</p>
        <p>Outstanding {{ \App\Support\Money::format($invoice->balance) }}</p>
        <p class="mt-2 text-xs text-ink/50">Employee credit is not shown here because it is not revenue.</p>
    </div>
    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        @if (auth()->user()->hasPermission('billing.receive'))
            <form method="POST" action="{{ route('receipts.store', $invoice) }}" class="panel space-y-2">
                @csrf
                <h2 class="font-semibold">Record a receipt</h2>
                <input class="input" name="amount" required>
                <select class="input" name="method"><option>cash</option><option>bank</option><option>cheque</option><option>online</option></select>
                <input class="input" name="reference" placeholder="Reference">
                <input class="input" type="date" name="received_on" value="{{ now()->toDateString() }}" required>
                <button class="btn">Save receipt</button>
            </form>
        @endif
        @if (auth()->user()->hasPermission('billing.refund'))
            <form method="POST" action="{{ route('credit-notes.store', $invoice) }}" class="panel space-y-2">
                @csrf
                <h2 class="font-semibold">Credit note</h2>
                <input class="input" name="amount" required>
                <textarea class="input" name="reason" rows="2" required></textarea>
                <button class="btn">Issue credit note</button>
            </form>
        @endif
    </div>
    <section class="panel mt-4">
        <h2 class="font-semibold">Receipts</h2>
        <ul class="mt-2 text-sm">
            @foreach ($invoice->receipts as $receipt)
                <li>{{ $receipt->receipt_no }} · {{ \App\Support\Money::format($receipt->amount) }} · {{ $receipt->method }} · {{ $receipt->receiver->name }} · {{ $receipt->received_on->format('d M Y') }}</li>
            @endforeach
        </ul>
        <h2 class="mt-4 font-semibold">Credit notes</h2>
        <ul class="mt-2 text-sm">
            @foreach ($invoice->creditNotes as $note)
                <li>{{ $note->credit_no }} · {{ \App\Support\Money::format($note->amount) }} · {{ $note->reason }}</li>
            @endforeach
        </ul>
    </section>
</x-app-layout>
