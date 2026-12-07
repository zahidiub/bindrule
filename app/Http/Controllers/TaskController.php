<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Support\Sequence;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('tasks.view'), 403);
        $user = $request->user();
        $tasks = Task::query()->with(['serviceCase', 'assignee'])->latest();
        if (! $user->hasPermission('cases.view_all') && $user->employee) {
            $tasks->where('assignee_employee_id', $user->employee->id);
        }

        return view('tasks.index', ['tasks' => $tasks->paginate(20)]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('tasks.manage'), 403);
        $data = $request->validate([
            'case_id' => ['nullable', 'exists:service_cases,id'],
            'title' => ['required', 'string', 'max:180'],
            'assignee_employee_id' => ['nullable', 'exists:employees,id'],
            'priority' => ['required', Rule::in(['low', 'normal', 'high', 'urgent'])],
            'due_on' => ['nullable', 'date'],
        ]);

        Task::query()->create($data + [
            'task_no' => Sequence::next('task', 'TSK'),
            'assigned_by' => $request->user()->id,
            'status' => 'open',
        ]);

        return back()->with('status', 'Task created.');
    }

    public function status(Request $request, Task $task): RedirectResponse
    {
        $user = $request->user();
        $mine = $user->employee && $task->assignee_employee_id === $user->employee->id;
        abort_unless($mine || $user->hasPermission('tasks.manage'), 403);
        $data = $request->validate(['status' => ['required', Rule::in(['open', 'in_progress', 'done', 'cancelled'])]]);
        $task->update([
            'status' => $data['status'],
            'completed_at' => $data['status'] === 'done' ? now() : null,
        ]);

        return back()->with('status', 'Task updated.');
    }
}
