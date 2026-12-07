<x-app-layout title="Tax cases" eyebrow="Work">
    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <input class="input mt-0 max-w-xs" name="q" value="{{ request('q') }}" placeholder="Case, client, or title">
        <select class="input mt-0 max-w-[14rem]" name="status">
            <option value="">Any status</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <input class="input mt-0 max-w-[8rem]" name="tax_year" value="{{ request('tax_year') }}" placeholder="Tax year">
        <button class="btn">Filter</button>
        @if (auth()->user()->hasPermission('cases.create'))
            <a class="btn-quiet" href="{{ route('cases.create') }}">Open case</a>
        @endif
    </form>
    <div class="panel overflow-x-auto">
        <table class="table">
            <thead><tr><th>Case</th><th>Client</th><th>Service</th><th>Status</th><th>Standard fee</th><th>Net charge</th></tr></thead>
            <tbody>
            @foreach ($cases as $case)
                <tr>
                    <td><a class="text-copper" href="{{ route('cases.show', $case) }}">{{ $case->case_no }}</a></td>
                    <td>{{ $case->client->client_no }}</td>
                    <td>{{ $case->service->name }}</td>
                    <td>{{ $case->status->label() }}</td>
                    <td>{{ \App\Support\Money::format($case->standard_fee) }}</td>
                    <td>{{ \App\Support\Money::format($case->net_charge) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $cases->links() }}</div>
    </div>
</x-app-layout>
