<x-app-layout :title="$employee->name" eyebrow="{{ $employee->employee_no }}">
    <div class="grid gap-4 lg:grid-cols-2">
        <section class="panel">
            <p>{{ $employee->designation?->name ?? 'No designation' }} · {{ $employee->department?->name ?? 'No department' }}</p>
            <p class="mt-2 text-sm">{{ $employee->email }} · {{ $employee->status }} since {{ $employee->joining_date->format('d M Y') }}</p>
            @if (auth()->user()->hasPermission('employees.manage'))
                <p class="mt-2 text-sm">CNIC {{ \App\Support\SensitiveValue::mask($employee->cnic) }}</p>
            @endif
            <h2 class="mt-4 font-semibold">Employment history</h2>
            <ul class="mt-2 text-sm">
                @foreach ($employee->histories as $history)
                    <li>{{ $history->effective_on->format('d M Y') }} · {{ $history->designation?->name ?? '—' }} · {{ $history->notes }}</li>
                @endforeach
            </ul>
            @if (auth()->user()->hasPermission('hr.offboard') && $employee->status !== 'exited')
                <form method="POST" action="{{ route('employees.offboard', $employee) }}" class="mt-4">@csrf<button class="btn">Offboard and disable login</button></form>
            @endif
        </section>
        <section class="panel">
            <h2 class="font-semibold">Training</h2>
            <ul class="mt-2 text-sm">@foreach ($trainings as $training)<li>{{ $training->title }} · {{ $training->completed_on?->format('d M Y') }}</li>@endforeach</ul>
            @if (auth()->user()->hasPermission('employees.manage'))
                <form method="POST" action="{{ route('employees.training', $employee) }}" class="mt-3 space-y-2">
                    @csrf
                    <input class="input" name="title" placeholder="Training or certification" required>
                    <input class="input" type="date" name="completed_on">
                    <input class="input" type="date" name="expires_on">
                    <button class="btn">Add training</button>
                </form>
            @endif
            @if (auth()->user()->hasPermission('hr.confidential'))
                <h2 class="mt-6 font-semibold">Confidential HR</h2>
                <ul class="mt-2 text-sm">@foreach ($notes as $note)<li>{{ $note->category }} · {{ $note->body }}</li>@endforeach</ul>
                <form method="POST" action="{{ route('employees.notes', $employee) }}" class="mt-3 space-y-2">
                    @csrf
                    <select class="input" name="category"><option>grievance</option><option>discipline</option><option>other</option></select>
                    <textarea class="input" name="body" rows="3" required></textarea>
                    <button class="btn">Save confidential note</button>
                </form>
            @endif
        </section>
    </div>
</x-app-layout>
