<x-app-layout title="Cashbook" eyebrow="Finance">
    <div class="mb-4 grid gap-4 md:grid-cols-2">
        @foreach ($accounts as $account)
            <div class="panel"><p class="text-sm text-ink/60">{{ $account->name }}</p><p class="text-2xl font-semibold">{{ \App\Support\Money::format($balances[$account->id]) }}</p></div>
        @endforeach
    </div>
    @if (auth()->user()->hasPermission('finance.manage'))
        <form method="POST" action="{{ route('cashbook.store') }}" class="panel mb-4 grid gap-3 md:grid-cols-3">
            @csrf
            <select class="input" name="cash_account_id">@foreach ($accounts as $account)<option value="{{ $account->id }}">{{ $account->name }}</option>@endforeach</select>
            <input class="input" type="date" name="entry_date" value="{{ now()->toDateString() }}" required>
            <select class="input" name="direction"><option value="in">In</option><option value="out">Out</option></select>
            <input class="input" name="amount" placeholder="Amount" required>
            <input class="input" name="category" placeholder="Category" required>
            <input class="input" name="description" placeholder="Description" required>
            <button class="btn">Record</button>
        </form>
    @endif
    <div class="panel">
        @foreach ($entries as $entry)
            <p class="border-b border-line py-2 text-sm">{{ $entry->entry_date->format('d M Y') }} · {{ $entry->account->name }} · {{ $entry->direction }} {{ \App\Support\Money::format($entry->amount) }} · {{ $entry->description }}</p>
        @endforeach
        <div class="mt-4">{{ $entries->links() }}</div>
    </div>
</x-app-layout>
