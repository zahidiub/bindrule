<x-app-layout title="Attendance" eyebrow="HR">
    @if ($employees->isNotEmpty())
        <form method="POST" action="{{ route('attendance.store') }}" class="panel mb-4 grid gap-3 md:grid-cols-4">
            @csrf
            <select class="input" name="employee_id" required>@foreach ($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->name }}</option>@endforeach</select>
            <input class="input" type="date" name="work_date" value="{{ now()->toDateString() }}" required>
            <select class="input" name="status"><option>present</option><option>late</option><option>absent</option><option>leave</option><option>holiday</option></select>
            <input class="input" type="time" name="check_in">
            <button class="btn">Save attendance</button>
        </form>
    @endif
    <div class="panel">
        @foreach ($records as $record)
            <p class="border-b border-line py-2 text-sm">{{ $record->work_date->format('d M Y') }} · {{ $record->employee->name }} · {{ $record->status }}</p>
        @endforeach
        <div class="mt-4">{{ $records->links() }}</div>
    </div>
</x-app-layout>
