<x-app-layout title="Audit log" eyebrow="Security">
    <form method="GET" class="mb-4 flex gap-2">
        <input class="input mt-0 max-w-xs" name="action" value="{{ request('action') }}" placeholder="Action">
        <button class="btn">Filter</button>
    </form>
    <div class="panel">
        @foreach ($logs as $log)
            <p class="border-b border-line py-2 text-sm"><span class="text-ink/50">{{ $log->created_at->format('d M Y H:i') }}</span> {{ $log->user?->name ?? 'System' }} · {{ $log->action }} · {{ $log->summary }}</p>
        @endforeach
        <div class="mt-4">{{ $logs->links() }}</div>
    </div>
</x-app-layout>
