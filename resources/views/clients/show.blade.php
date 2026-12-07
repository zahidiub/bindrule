<x-app-layout :title="$client->legal_name" eyebrow="{{ $client->client_no }}">
    <div class="mb-4 flex flex-wrap gap-2">
        @if (auth()->user()->hasPermission('clients.update'))
            <a class="btn-quiet" href="{{ route('clients.edit', $client) }}">Edit</a>
        @endif
        @if (auth()->user()->hasPermission('cases.create'))
            <a class="btn" href="{{ route('cases.create', ['client' => $client->id]) }}">Open case</a>
        @endif
        @if (auth()->user()->hasPermission('clients.deactivate'))
            <form method="POST" action="{{ route('clients.deactivate', $client) }}">@csrf<button class="btn-quiet">{{ $client->status === 'active' ? 'Deactivate' : 'Reactivate' }}</button></form>
        @endif
    </div>
    <div class="grid gap-4 lg:grid-cols-3">
        <section class="panel lg:col-span-1">
            <p>{{ ucfirst($client->type) }} · {{ ucfirst($client->status) }}</p>
            <p class="mt-2 text-sm">{{ $client->email }}</p>
            <p class="text-sm">{{ auth()->user()->hasPermission('clients.view_sensitive') ? $client->phone : \App\Support\SensitiveValue::mask($client->phone) }}</p>
            <p class="mt-2 text-sm">{{ $client->address }} {{ $client->city }}</p>
            @if (auth()->user()->hasPermission('clients.view_sensitive'))
                <p class="mt-3 text-sm">{{ strtoupper((string) $client->identifier_type) }} {{ $client->identifier }}</p>
                <p class="text-sm">NTN {{ $client->taxProfile->ntn ?? '—' }}</p>
            @else
                <p class="mt-3 text-sm text-ink/60">Identity and tax identifiers are restricted.</p>
            @endif
            <p class="mt-3 text-xs text-ink/50">Consent {{ $client->consent_at?->format('d M Y') ?? 'not recorded' }}</p>
        </section>
        <section class="panel lg:col-span-2">
            <h2 class="font-semibold">Cases</h2>
            <ul class="mt-3 space-y-2 text-sm">
                @foreach ($client->cases as $case)
                    <li><a class="text-copper" href="{{ route('cases.show', $case) }}">{{ $case->case_no }}</a> {{ $case->title }} · {{ $case->status->label() }}</li>
                @endforeach
            </ul>
            @if (auth()->user()->hasPermission('billing.view'))
                <h2 class="mt-6 font-semibold">Invoices</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach ($client->invoices as $invoice)
                        <li><a class="text-copper" href="{{ route('invoices.show', $invoice) }}">{{ $invoice->invoice_no }}</a> {{ \App\Support\Money::format($invoice->balance) }} outstanding</li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
    @if (auth()->user()->hasPermission('clients.update'))
        <div class="mt-4 grid gap-4 lg:grid-cols-2">
            <form method="POST" action="{{ route('clients.communications.store', $client) }}" class="panel space-y-3">
                @csrf
                <h2 class="font-semibold">Communication</h2>
                <select class="input" name="channel">@foreach (['phone','email','walk_in','whatsapp','meeting'] as $channel)<option>{{ $channel }}</option>@endforeach</select>
                <select class="input" name="direction"><option>inbound</option><option>outbound</option><option>internal</option></select>
                <select class="input" name="visibility"><option>internal</option><option>client</option></select>
                <input class="input" name="subject" placeholder="Subject">
                <textarea class="input" name="body" rows="3" required></textarea>
                <button class="btn">Save note</button>
            </form>
            <form method="POST" action="{{ route('clients.appointments.store', $client) }}" class="panel space-y-3">
                @csrf
                <h2 class="font-semibold">Appointment</h2>
                <select class="input" name="employee_id">@foreach (\App\Models\Employee::query()->whereIn('status', ['active','probation'])->orderBy('first_name')->get() as $employee)<option value="{{ $employee->id }}">{{ $employee->name }}</option>@endforeach</select>
                <input class="input" type="datetime-local" name="starts_at" required>
                <input class="input" name="subject" placeholder="Subject" required>
                <button class="btn">Schedule</button>
            </form>
        </div>
    @endif
    <section class="panel mt-4">
        <h2 class="font-semibold">History</h2>
        <ul class="mt-3 space-y-2 text-sm">
            @foreach ($client->communications as $note)
                <li><span class="text-ink/50">{{ $note->occurred_at->format('d M Y H:i') }}</span> {{ $note->visibility }} · {{ $note->body }}</li>
            @endforeach
            @foreach ($client->appointments as $appointment)
                <li><span class="text-ink/50">{{ $appointment->starts_at->format('d M Y H:i') }}</span> Appointment · {{ $appointment->subject }}</li>
            @endforeach
        </ul>
    </section>
</x-app-layout>
