<x-app-layout title="Tasks" eyebrow="Work">
    @if (auth()->user()->hasPermission('tasks.manage'))
        <form method="POST" action="{{ route('tasks.store') }}" class="panel mb-4 grid gap-3 md:grid-cols-4">
            @csrf
            <input class="input" name="title" placeholder="Task" required>
            <input class="input" name="case_id" placeholder="Case id">
            <select class="input" name="priority"><option>normal</option><option>high</option><option>urgent</option><option>low</option></select>
            <input class="input" type="date" name="due_on">
            <button class="btn">Add task</button>
        </form>
    @endif
    <div class="panel">
        @foreach ($tasks as $task)
            <form method="POST" action="{{ route('tasks.status', $task) }}" class="flex flex-wrap items-center justify-between gap-2 border-b border-line py-2 text-sm">
                @csrf
                <span>{{ $task->task_no }} · {{ $task->title }} · {{ $task->serviceCase->case_no ?? 'Office' }}</span>
                <span class="flex gap-2">
                    <select class="input mt-0" name="status">@foreach (['open','in_progress','done','cancelled'] as $status)<option @selected($task->status === $status)>{{ $status }}</option>@endforeach</select>
                    <button class="btn-quiet">Update</button>
                </span>
            </form>
        @endforeach
        <div class="mt-4">{{ $tasks->links() }}</div>
    </div>
</x-app-layout>
