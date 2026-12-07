<x-app-layout title="Expenses" eyebrow="Finance">
    @if (auth()->user()->hasPermission('expenses.submit'))
        <form method="POST" action="{{ route('expenses.store') }}" class="panel mb-4 grid gap-3 md:grid-cols-4">
            @csrf
            <select class="input" name="category_id" required>@foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select>
            <input class="input" name="amount" placeholder="Amount" required>
            <input class="input" type="date" name="spent_on" value="{{ now()->toDateString() }}" required>
            <input class="input" name="description" placeholder="Description" required>
            <button class="btn">Submit claim</button>
        </form>
    @endif
    <div class="panel">
        @foreach ($expenses as $expense)
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line py-2 text-sm">
                <span>{{ $expense->expense_no }} · {{ $expense->employee->name }} · {{ \App\Support\Money::format($expense->amount) }} · {{ $expense->status }}</span>
                @if ($expense->status === 'submitted' && auth()->user()->hasPermission('expenses.approve'))
                    <form method="POST" action="{{ route('expenses.decide', $expense) }}">@csrf
                        <button class="btn-quiet" name="decision" value="approved">Approve</button>
                        <button class="btn-quiet" name="decision" value="paid">Pay</button>
                        <button class="btn-quiet" name="decision" value="rejected">Reject</button>
                    </form>
                @endif
            </div>
        @endforeach
        <div class="mt-4">{{ $expenses->links() }}</div>
    </div>
</x-app-layout>
