<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('hr.attendance') || $user->hasPermission('performance.view_own'), 403);
        $records = AttendanceRecord::query()->with('employee')->latest('work_date');
        if (! $user->hasPermission('hr.attendance') && $user->employee) {
            $records->where('employee_id', $user->employee->id);
        }

        return view('attendance.index', [
            'records' => $records->paginate(30),
            'employees' => $user->hasPermission('hr.attendance')
                ? Employee::query()->whereIn('status', ['active', 'probation'])->orderBy('first_name')->get()
                : collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('hr.attendance'), 403);
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'work_date' => ['required', 'date'],
            'status' => ['required', Rule::in(['present', 'absent', 'late', 'leave', 'holiday'])],
            'check_in' => ['nullable', 'date_format:H:i'],
            'check_out' => ['nullable', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        AttendanceRecord::query()->updateOrCreate(
            ['employee_id' => $data['employee_id'], 'work_date' => $data['work_date']],
            $data + ['recorded_by' => $request->user()->id],
        );

        return back()->with('status', 'Attendance saved.');
    }
}
