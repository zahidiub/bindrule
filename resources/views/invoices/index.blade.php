<x-app-layout title="Invoices" eyebrow="Billing">
    <div class="panel overflow-x-auto">
        <table class="table">
            <thead><tr><th>Invoice</th><th>Client</th><th>Standard</th><th>Discount</th><th>Net</th><th>Collected</th><th>Outstanding</th><th>Status</th></tr></thead>
            <tbody>
            @foreach ($invoices as $invoice)
                <tr>
                    <td><a class="text-copper" href="{{ route('invoices.show', $invoice) }}">{{ $invoice->invoice_no }}</a></td>
                    <td>{{ $invoice->client->client_no }}</td>
                    <td>{{ \App\Support\Money::format($invoice->standard_fee) }}</td>
                    <td>{{ \App\Support\Money::format($invoice->discount_amount) }}</td>
                    <td>{{ \App\Support\Money::format($invoice->net_charge) }}</td>
                    <td>{{ \App\Support\Money::format($invoice->amount_paid) }}</td>
                    <td>{{ \App\Support\Money::format($invoice->balance) }}</td>
                    <td>{{ $invoice->status }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $invoices->links() }}</div>
    </div>
</x-app-layout>
