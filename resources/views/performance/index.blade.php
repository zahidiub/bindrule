<x-app-layout title="Performance" eyebrow="People">
    <p class="mb-4 text-sm">Your finalized service credit is {{ \App\Support\Money::format($ownCredit) }}. This is performance credit, not salary, commission, or cash received.</p>
    @if (auth()->user()->hasPermission('performance.finalize'))
        <form method="POST" action="{{ route('performance.store') }}" class="panel mb-4 grid gap-3 md:grid-cols-3">
            @csrf
            <select class="input" name="employee_id" required>@foreach ($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->name }}</option>@endforeach</select>
            <input class="input" type="date" name="period_start" required>
            <input class="input" type="date" name="period_end" required>
            @foreach (['productivity' => 'Productivity', 'quality' => 'Quality', 'timeliness' => 'Timeliness', 'client_service' => 'Client service', 'conduct' => 'Conduct'] as $field => $label)
                <label class="text-sm">{{ $label }}<input class="input" name="{{ $field }}" value="80" required></label>
            @endforeach
            <input class="input" name="service_value_target" placeholder="Service value target">
            <textarea class="input md:col-span-2" name="comments" rows="2" placeholder="Review comments"></textarea>
            <button class="btn">Save draft review</button>
        </form>
    @endif
    <div class="panel">
        @foreach ($reviews as $review)
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line py-2 text-sm">
                <span>{{ $review->employee->name }} · {{ $review->total_score }} · {{ $review->rating }} · {{ $review->status }}</span>
                @if ($review->status === 'draft' && auth()->user()->hasPermission('performance.finalize'))
                    <form method="POST" action="{{ route('performance.finalize', $review) }}">@csrf<button class="btn-quiet">Finalize</button></form>
                @endif
            </div>
        @endforeach
        <div class="mt-4">{{ $reviews->links() }}</div>
    </div>
</x-app-layout>
