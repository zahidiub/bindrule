<x-app-layout title="Leave" eyebrow="HR">
    @if (auth()->user()->employee)
        <form method="POST" action="{{ route('leave.store') }}" class="panel mb-4 grid gap-3 md:grid-cols-4">
            @csrf
            <select class="input" name="leave_type_id" required>@foreach ($types as $type)<option value="{{ $type->id }}">{{ $type->name }} ({{ $type->annual_quota }})</option>@endforeach</select>
            <input class="input" type="date" name="starts_on" required>
            <input class="input" type="date" name="ends_on" required>
            <input class="input" name="days" placeholder="Days" required>
            <input class="input md:col-span-3" name="reason" placeholder="Reason" required>
            <button class="btn">Request leave</button>
        </form>
    @endif
    <div class="panel">
        @foreach ($requests as $leave)
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line py-2 text-sm">
                <span>{{ $leave->employee->name }} · {{ $leave->type->name }} · {{ $leave->days }} days · {{ $leave->status }}</span>
                @if ($leave->status === 'pending' && auth()->user()->hasPermission('hr.leave'))
                    <form method="POST" action="{{ route('leave.decide', $leave) }}" class="flex gap-2">
                        @csrf
                        <button class="btn-quiet" name="decision" value="approved">Approve</button>
                        <button class="btn-quiet" name="decision" value="rejected">Reject</button>
                    </form>
                @endif
            </div>
        @endforeach
        <div class="mt-4">{{ $requests->links() }}</div>
    </div>
</x-app-layout>
