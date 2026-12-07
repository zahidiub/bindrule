<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\EmploymentHistory;
use App\Models\HrNote;
use App\Models\OffboardingItem;
use App\Models\TrainingRecord;
use App\Services\AuditLogger;
use App\Support\SensitiveValue;
use App\Support\Sequence;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->hasPermission('employees.view'), 403);

        return view('employees.index', [
            'employees' => Employee::query()->with(['department', 'designation', 'user'])->orderBy('first_name')->paginate(20),
            'departments' => Department::query()->orderBy('name')->get(),
            'designations' => Designation::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('employees.manage'), 403);
        $data = $this->validated($request);
        $employee = Employee::query()->create($data + [
            'employee_no' => Sequence::next('employee', 'EMP', 4),
        ]);
        EmploymentHistory::query()->create([
            'employee_id' => $employee->id,
            'department_id' => $employee->department_id,
            'designation_id' => $employee->designation_id,
            'effective_on' => $employee->joining_date,
            'notes' => 'Joined',
        ]);

        return redirect()->route('employees.show', $employee)->with('status', 'Employee '.$employee->employee_no.' created.');
    }

    public function show(Employee $employee): View
    {
        $user = auth()->user();
        $self = $user->employee?->id === $employee->id;
        abort_unless($user->hasPermission('employees.view') || $self, 403);
        $employee->load(['department', 'designation', 'manager', 'user.roles', 'histories.department', 'histories.designation']);

        return view('employees.show', [
            'employee' => $employee,
            'trainings' => TrainingRecord::query()->where('employee_id', $employee->id)->latest()->get(),
            'notes' => $user->hasPermission('hr.confidential')
                ? HrNote::query()->where('employee_id', $employee->id)->latest()->get()
                : collect(),
            'offboarding' => OffboardingItem::query()->where('employee_id', $employee->id)->get(),
            'departments' => Department::query()->orderBy('name')->get(),
            'designations' => Designation::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('employees.manage'), 403);
        $before = [$employee->department_id, $employee->designation_id];
        $employee->update($this->validated($request));
        if ($before !== [$employee->department_id, $employee->designation_id]) {
            EmploymentHistory::query()->create([
                'employee_id' => $employee->id,
                'department_id' => $employee->department_id,
                'designation_id' => $employee->designation_id,
                'effective_on' => now()->toDateString(),
                'notes' => 'Assignment change',
            ]);
        }

        return back()->with('status', 'Employee record updated.');
    }

    public function offboard(Request $request, Employee $employee): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('hr.offboard'), 403);
        DB::transaction(function () use ($employee, $request) {
            $employee->update(['status' => 'exited', 'exit_date' => now()->toDateString()]);
            if ($employee->user) {
                $employee->user->forceFill([
                    'status' => 'disabled',
                    'remember_token' => null,
                ])->save();
                DB::table('sessions')->where('user_id', $employee->user->id)->delete();
            }
            foreach (['Handover notes', 'Asset return', 'Access revocation', 'Final settlement checklist'] as $label) {
                OffboardingItem::query()->create([
                    'employee_id' => $employee->id,
                    'label' => $label,
                    'completed' => $label === 'Access revocation',
                    'completed_by' => $label === 'Access revocation' ? $request->user()->id : null,
                    'completed_at' => $label === 'Access revocation' ? now() : null,
                ]);
            }
            AuditLogger::record('employee.offboarded', $employee, 'Login disabled. Historical records retained.');
        });

        return back()->with('status', 'Employee offboarded and login disabled.');
    }

    public function note(Request $request, Employee $employee): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('hr.confidential'), 403);
        $data = $request->validate([
            'category' => ['required', Rule::in(['grievance', 'discipline', 'other'])],
            'body' => ['required', 'string', 'max:5000'],
        ]);
        HrNote::query()->create($data + [
            'employee_id' => $employee->id,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('status', 'Confidential note stored.');
    }

    public function training(Request $request, Employee $employee): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('employees.manage'), 403);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'provider' => ['nullable', 'string', 'max:160'],
            'completed_on' => ['nullable', 'date'],
            'expires_on' => ['nullable', 'date'],
        ]);
        TrainingRecord::query()->create($data + ['employee_id' => $employee->id]);

        return back()->with('status', 'Training record added.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'cnic' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'emergency_contact' => ['nullable', 'string', 'max:255'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'designation_id' => ['nullable', 'exists:designations,id'],
            'manager_id' => ['nullable', 'exists:employees,id'],
            'employment_type' => ['required', Rule::in(['permanent', 'contract', 'probation', 'intern'])],
            'status' => ['required', Rule::in(['active', 'probation', 'suspended', 'exited'])],
            'joining_date' => ['required', 'date'],
            'probation_end' => ['nullable', 'date'],
        ]);
        $data['phone_hash'] = SensitiveValue::hash($data['phone'] ?? null);
        $data['cnic_hash'] = SensitiveValue::hash($data['cnic'] ?? null);

        return $data;
    }
}
