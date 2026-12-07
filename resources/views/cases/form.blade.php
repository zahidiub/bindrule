<x-app-layout title="Open a case" eyebrow="Tax service">
    <form method="POST" action="{{ route('cases.store') }}" class="panel grid gap-4 md:grid-cols-2">
        @csrf
        <div>
            <label class="label">Client</label>
            <select class="input" name="client_id" required>
                @foreach ($clients as $client)
                    <option value="{{ $client->id }}" @selected(old('client_id', $selectedClient) == $client->id)>{{ $client->client_no }} — {{ $client->legal_name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label">Service</label>
            <select class="input" name="service_id" required>
                @foreach ($services as $service)
                    <option value="{{ $service->id }}">{{ $service->name }} — {{ \App\Support\Money::format($service->currentFee->amount ?? 0) }}</option>
                @endforeach
            </select>
        </div>
        <div><label class="label">Tax year</label><input class="input" name="tax_year" value="{{ old('tax_year', '2026') }}" required></div>
        <div><label class="label">Title</label><input class="input" name="title" value="{{ old('title') }}" required></div>
        <div>
            <label class="label">Priority</label>
            <select class="input" name="priority"><option>normal</option><option>low</option><option>high</option><option>urgent</option></select>
        </div>
        <div><label class="label">Target date</label><input class="input" type="date" name="target_on" value="{{ old('target_on') }}"></div>
        <p class="md:col-span-2 text-sm text-ink/60">The current catalogue fee is copied onto the case. Later fee changes do not rewrite it. These screens record the engagement. They do not calculate or file a return.</p>
        <div><button class="btn">Open case</button></div>
    </form>
</x-app-layout>
