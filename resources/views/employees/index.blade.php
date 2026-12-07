<x-app-layout title="Employees" eyebrow="People">
    @if (auth()->user()->hasPermission('employees.manage'))
        <form method="POST" action="{{ route('employees.store') }}" class="panel mb-4 grid gap-3 md:grid-cols-3">
            @csrf
            <input class="input" name="first_name" placeholder="First name" required>
            <input class="input" name="last_name" placeholder="Last name" required>
            <input class="input" type="email" name="email" placeholder="Email">
            <input class="input" name="phone" placeholder="Phone">
            <select class="input" name="department_id"><option value="">Department</option>@foreach ($departments as $department)<option value="{{ $department->id }}">{{ $department->name }}</option>@endforeach</select>
            <select class="input" name="designation_id"><option value="">Designation</option>@foreach ($designations as $designation)<option value="{{ $designation->id }}">{{ $designation->name }}</option>@endforeach</select>
            <select class="input" name="employment_type"><option>permanent</option><option>contract</option><option>probation</option><option>intern</option></select>
            <select class="input" name="status"><option>active</option><option>probation</option></select>
            <input class="input" type="date" name="joining_date" value="{{ now()->toDateString() }}" required>
            <button class="btn">Add employee</button>
        </form>
    @endif
    <div class="panel overflow-x-auto">
        <table class="table">
            <thead><tr><th>Number</th><th>Name</th><th>Department</th><th>Status</th><th>Login</th></tr></thead>
            <tbody>
            @foreach ($employees as $employee)
                <tr>
                    <td><a class="text-copper" href="{{ route('employees.show', $employee) }}">{{ $employee->employee_no }}</a></td>
                    <td>{{ $employee->name }}</td>
                    <td>{{ $employee->department?->name ?? '—' }}</td>
                    <td>{{ $employee->status }}</td>
                    <td>{{ $employee->user->email ?? 'No login' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $employees->links() }}</div>
    </div>
</x-app-layout>
