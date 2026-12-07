<x-app-layout title="Service catalogue" eyebrow="Fees">
    <p class="mb-4 text-sm text-ink/60">Sample fees from the requirements draft. Replace them with the firm's approved tariff. Changing a fee starts a new version and leaves old cases unchanged.</p>
    <div class="panel overflow-x-auto">
        <table class="table">
            <thead><tr><th>Code</th><th>Service</th><th>Current fee</th><th>Review</th>@if ($canManage)<th>New fee</th>@endif</tr></thead>
            <tbody>
            @foreach ($services as $service)
                <tr>
                    <td>{{ $service->code }}</td>
                    <td>{{ $service->name }}</td>
                    <td>{{ \App\Support\Money::format($service->currentFee->amount ?? 0) }}</td>
                    <td>{{ $service->requires_review ? 'Required' : 'Optional' }}</td>
                    @if ($canManage)
                        <td>
                            <form method="POST" action="{{ route('services.fees', $service) }}" class="flex gap-2">
                                @csrf
                                <input class="input mt-0" name="amount" placeholder="Amount" required>
                                <input class="input mt-0" type="date" name="effective_from" value="{{ now()->toDateString() }}" required>
                                <button class="btn-quiet">Version</button>
                            </form>
                        </td>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @if ($canManage)
        <form method="POST" action="{{ route('services.store') }}" class="panel mt-4 grid gap-3 md:grid-cols-2">
            @csrf
            <select class="input" name="category_id" required>@foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select>
            <input class="input" name="code" placeholder="Code" required>
            <input class="input" name="name" placeholder="Name" required>
            <input class="input" name="amount" placeholder="Standard fee PKR" required>
            <input class="input" type="number" name="turnaround_days" value="7" required>
            <label class="text-sm"><input type="checkbox" name="requires_review" value="1"> Review required</label>
            <textarea class="input md:col-span-2" name="checklist" rows="4" placeholder="One checklist line per row"></textarea>
            <button class="btn">Add service</button>
        </form>
    @endif
</x-app-layout>
