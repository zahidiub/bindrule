<x-app-layout title="Dashboard" eyebrow="Today">
    <div class="grid gap-4 md:grid-cols-4">
        <div class="panel"><p class="text-sm text-ink/60">Open cases</p><p class="mt-2 text-2xl font-semibold">{{ $openCases }}</p></div>
        <div class="panel"><p class="text-sm text-ink/60">Overdue</p><p class="mt-2 text-2xl font-semibold">{{ $overdueCases }}</p></div>
        <div class="panel"><p class="text-sm text-ink/60">My credit this month</p><p class="mt-2 text-2xl font-semibold">{{ \App\Support\Money::format($monthCredit) }}</p><p class="mt-1 text-xs text-ink/50">Standard service value, not cash collected.</p></div>
        <div class="panel"><p class="text-sm text-ink/60">Outstanding invoices</p><p class="mt-2 text-2xl font-semibold">{{ \App\Support\Money::format($outstanding) }}</p></div>
    </div>
    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        <section class="panel">
            <h2 class="font-semibold">My tasks</h2>
            <ul class="mt-3 space-y-2 text-sm">
                @forelse ($myTasks as $task)
                    <li class="flex justify-between gap-3"><span>{{ $task->title }}</span><span class="text-ink/50">{{ $task->due_on?->format('d M Y') }}</span></li>
                @empty
                    <li class="text-ink/50">No open tasks assigned to you.</li>
                @endforelse
            </ul>
            @if ($pendingDiscounts || $pendingLeave)
                <p class="mt-4 text-sm">Pending discounts: {{ $pendingDiscounts }}. Pending leave: {{ $pendingLeave }}.</p>
            @endif
        </section>
        <section class="panel">
            <h2 class="font-semibold">Notifications</h2>
            <ul class="mt-3 space-y-3 text-sm">
                @forelse ($notifications as $notification)
                    <li>
                        <p class="font-medium">{{ $notification->data['title'] ?? 'Notice' }}</p>
                        <p class="text-ink/70">{{ $notification->data['body'] ?? '' }}</p>
                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">@csrf<button class="text-copper">Mark read</button></form>
                    </li>
                @empty
                    <li class="text-ink/50">You are up to date.</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-app-layout>
