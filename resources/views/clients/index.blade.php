<x-app-layout title="Clients" eyebrow="Directory">
    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <input class="input mt-0 max-w-xs" name="q" value="{{ request('q') }}" placeholder="Name, number, or email">
        <select class="input mt-0 max-w-[10rem]" name="status">
            <option value="">Any status</option>
            <option value="active" @selected(request('status') === 'active')>Active</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
        </select>
        <button class="btn">Search</button>
        @if (auth()->user()->hasPermission('clients.create'))
            <a class="btn-quiet" href="{{ route('clients.create') }}">New client</a>
        @endif
    </form>
    <div class="panel overflow-x-auto">
        <table class="table">
            <thead><tr><th>Number</th><th>Name</th><th>Type</th><th>City</th><th>Status</th></tr></thead>
            <tbody>
            @foreach ($clients as $client)
                <tr>
                    <td><a class="text-copper" href="{{ route('clients.show', $client) }}">{{ $client->client_no }}</a></td>
                    <td>{{ $client->legal_name }}</td>
                    <td>{{ ucfirst($client->type) }}</td>
                    <td>{{ $client->city }}</td>
                    <td>{{ ucfirst($client->status) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $clients->links() }}</div>
    </div>
</x-app-layout>
