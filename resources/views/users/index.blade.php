<x-app-layout title="Users" eyebrow="Access">
    <form method="POST" action="{{ route('users.store') }}" class="panel mb-4 grid gap-3 md:grid-cols-3">
        @csrf
        <select class="input" name="employee_id" required>
            <option value="">Employee without a login</option>
            @foreach ($employees as $employee)
                <option value="{{ $employee->id }}">{{ $employee->employee_no }} · {{ $employee->name }}</option>
            @endforeach
        </select>
        <input class="input" type="email" name="email" placeholder="Work email" required>
        <select class="input" name="role_ids[]" required>@foreach ($roles as $role)<option value="{{ $role->id }}">{{ $role->name }}</option>@endforeach</select>
        <button class="btn">Create login</button>
    </form>
    <div class="panel">
        @foreach ($users as $user)
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line py-3 text-sm">
                <div>
                    <p class="font-medium">{{ $user->name }}</p>
                    <p class="text-ink/60">{{ $user->email }} · {{ $user->roles->pluck('name')->join(', ') }} · {{ $user->status }}</p>
                </div>
                <div class="flex gap-2">
                    <form method="POST" action="{{ route('users.password', $user) }}">@csrf<button class="btn-quiet">Temporary password</button></form>
                    <form method="POST" action="{{ route('users.status', $user) }}">@csrf
                        <input type="hidden" name="status" value="{{ $user->status === 'active' ? 'disabled' : 'active' }}">
                        <button class="btn-quiet">{{ $user->status === 'active' ? 'Disable' : 'Enable' }}</button>
                    </form>
                </div>
            </div>
        @endforeach
        <div class="mt-4">{{ $users->links() }}</div>
    </div>
</x-app-layout>
