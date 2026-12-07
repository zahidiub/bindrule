<x-app-layout title="Reports" eyebrow="Management">
    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <input class="input mt-0" type="date" name="from" value="{{ $from }}">
        <input class="input mt-0" type="date" name="to" value="{{ $to }}">
        <button class="btn">Apply</button>
        @if (auth()->user()->hasPermission('reports.export'))
            <a class="btn-quiet" href="{{ route('reports.export', ['from' => $from, 'to' => $to]) }}">Export CSV</a>
        @endif
    </form>
    <div class="grid gap-4 md:grid-cols-3">
        <div class="panel"><p class="text-sm text-ink/60">Billed standard / discount / net</p><p class="mt-2">{{ \App\Support\Money::format($summary['standard']) }} / {{ \App\Support\Money::format($summary['discount']) }} / {{ \App\Support\Money::format($summary['net']) }}</p></div>
        <div class="panel"><p class="text-sm text-ink/60">Collected in period</p><p class="mt-2 text-xl font-semibold">{{ \App\Support\Money::format($summary['collected']) }}</p></div>
        <div class="panel"><p class="text-sm text-ink/60">Outstanding now</p><p class="mt-2 text-xl font-semibold">{{ \App\Support\Money::format($summary['outstanding']) }}</p></div>
    </div>
    <p class="mt-4 text-sm text-ink/60">Cases opened {{ $summary['cases_opened'] }}, completed {{ $summary['cases_completed'] }}. Client identity numbers are not included.</p>
    <div class="panel mt-4 overflow-x-auto">
        <table class="table">
            <thead><tr><th>Employee</th><th>Case</th><th>Client</th><th>Standard</th><th>Discount</th><th>Net</th><th>Credit</th></tr></thead>
            <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td>{{ $row[0] }}</td><td>{{ $row[2] }}</td><td>{{ $row[3] }}</td>
                    <td>{{ \App\Support\Money::format($row[4]) }}</td>
                    <td>{{ \App\Support\Money::format($row[5]) }}</td>
                    <td>{{ \App\Support\Money::format($row[6]) }}</td>
                    <td>{{ \App\Support\Money::format($row[10]) }} ({{ $row[9] }}%)</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</x-app-layout>
