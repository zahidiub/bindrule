<x-app-layout title="Leads" eyebrow="Enquiries">
    @if (auth()->user()->hasPermission('leads.manage'))
        <form method="POST" action="{{ route('leads.store') }}" class="panel mb-4 grid gap-3 md:grid-cols-3">
            @csrf
            <input class="input" name="name" placeholder="Name" required>
            <input class="input" name="phone" placeholder="Phone">
            <input class="input" type="email" name="email" placeholder="Email">
            <select class="input" name="source"><option>walk_in</option><option>telephone</option><option>referral</option><option>website</option><option>campaign</option></select>
            <select class="input" name="interested_service_id"><option value="">Service interest</option>@foreach ($services as $service)<option value="{{ $service->id }}">{{ $service->name }}</option>@endforeach</select>
            <select class="input" name="owner_employee_id"><option value="">Follow-up owner</option>@foreach ($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->name }}</option>@endforeach</select>
            <input class="input" type="date" name="follow_up_on">
            <button class="btn">Capture lead</button>
        </form>
    @endif
    <div class="panel overflow-x-auto">
        <table class="table">
            <thead><tr><th>Lead</th><th>Name</th><th>Source</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach ($leads as $lead)
                <tr>
                    <td>{{ $lead->lead_no }}</td>
                    <td>{{ $lead->name }}</td>
                    <td>{{ $lead->source }}</td>
                    <td>
                        @if (auth()->user()->hasPermission('leads.manage'))
                            <form method="POST" action="{{ route('leads.update', $lead) }}" class="flex gap-2">
                                @csrf @method('PUT')
                                <select class="input mt-0" name="status">@foreach (['new','contacted','qualified','converted','lost','deferred'] as $status)<option @selected($lead->status === $status)>{{ $status }}</option>@endforeach</select>
                                <button class="btn-quiet">Save</button>
                            </form>
                        @else
                            {{ $lead->status }}
                        @endif
                    </td>
                    <td>
                        @if (auth()->user()->hasPermission('clients.create') && ! $lead->client_id)
                            <form method="POST" action="{{ route('leads.convert', $lead) }}">@csrf<button class="btn-quiet">Convert</button></form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $leads->links() }}</div>
    </div>
</x-app-layout>
