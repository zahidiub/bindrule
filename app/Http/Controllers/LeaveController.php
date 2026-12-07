<?php

namespace App\Http\Controllers;

use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaveController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('hr.leave') || $user->employee, 403);
        $requests = LeaveRequest::query()->with(['employee', 'type'])->latest();
        if (! $user->hasPermission('hr.leave') && $user->employee) {
            $requests->where('employee_id', $user->employee->id);
        }

        return view('leave.index', [
            'requests' => $requests->paginate(20),
            'types' => LeaveType::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403);
        $data = $request->validate([
            'leave_type_id' => ['required', 'exists:leave_types,id'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'days' => ['required', 'numeric', 'min:0.5', 'max:60'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        LeaveRequest::query()->create($data + [
            'employee_id' => $employee->id,
            'status' => 'pending',
        ]);

        return back()->with('status', 'Leave request submitted.');
    }

    public function decide(Request $request, LeaveRequest $leave): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('hr.leave'), 403);
        abort_if($leave->status !== 'pending', 422);
        $data = $request->validate(['decision' => ['required', 'in:approved,rejected']]);

        if ($data['decision'] === 'approved') {
            $balance = LeaveBalance::query()->firstOrCreate(
                [
                    'employee_id' => $leave->employee_id,
                    'leave_type_id' => $leave->leave_type_id,
                    'year' => (int) $leave->starts_on->year,
                ],
                ['allocated' => $leave->type->annual_quota, 'used' => 0],
            );
            $balance->update(['used' => bcadd((string) $balance->used, (string) $leave->days, 1)]);
        }

        $leave->update([
            'status' => $data['decision'],
            'decided_by' => $request->user()->id,
            'decided_at' => now(),
        ]);

        return back()->with('status', 'Leave '.$data['decision'].'.');
    }
}
