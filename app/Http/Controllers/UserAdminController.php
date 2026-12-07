<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use App\Rules\FirmPassword;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserAdminController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->hasPermission('users.manage'), 403);

        return view('users.index', [
            'users' => User::query()->with(['roles', 'employee'])->orderBy('name')->paginate(20),
            'roles' => Role::query()->orderBy('name')->get(),
            'employees' => Employee::query()->whereNull('user_id')->where('status', '!=', 'exited')->orderBy('first_name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('users.manage'), 403);
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role_ids' => ['required', 'array', 'min:1'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
        ]);

        $employee = Employee::query()->findOrFail($data['employee_id']);
        abort_if($employee->user_id, 422, 'This employee already has a login.');
        $temporary = Str::password(16);

        $user = User::query()->create([
            'name' => $employee->name,
            'email' => strtolower($data['email']),
            'password' => $temporary,
            'status' => 'active',
            'must_change_password' => true,
        ]);
        $employee->update(['user_id' => $user->id, 'email' => $user->email]);
        $user->roles()->sync(collect($data['role_ids'])->mapWithKeys(fn ($id) => [$id => ['assigned_by' => $request->user()->id, 'created_at' => now()]])->all());
        AuditLogger::record('user.provisioned', $user, 'Login created for '.$employee->employee_no.'.');

        return back()->with('status', 'Login created. Temporary password: '.$temporary.' — share it securely and ask the employee to change it.');
    }

    public function status(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('users.manage'), 403);
        abort_if($request->user()->id === $user->id, 403, 'You cannot disable your own account.');
        $data = $request->validate(['status' => ['required', 'in:active,suspended,disabled']]);
        $user->forceFill(['status' => $data['status']])->save();
        if ($data['status'] !== 'active') {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }
        AuditLogger::record('user.status', $user, 'Account status set to '.$data['status'].'.');

        return back()->with('status', 'Account status updated.');
    }

    public function password(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('users.manage'), 403);
        $temporary = Str::password(16);
        validator(['password' => $temporary], ['password' => [new FirmPassword($user)]])->validate();
        $user->forceFill([
            'password' => $temporary,
            'must_change_password' => true,
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ])->save();
        AuditLogger::record('user.password_reset', $user, 'Temporary password issued by an administrator.');

        return back()->with('status', 'Temporary password for '.$user->email.': '.$temporary);
    }
}
