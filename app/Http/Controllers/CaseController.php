<?php

namespace App\Http\Controllers;

use App\Enums\CaseStatus;
use App\Models\CaseActivity;
use App\Models\CaseChecklistItem;
use App\Models\ChecklistTemplate;
use App\Models\Client;
use App\Models\Employee;
use App\Models\Service;
use App\Models\ServiceCase;
use App\Models\Task;
use App\Services\CaseWorkflow;
use App\Support\Money;
use App\Support\Sequence;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CaseController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('cases.view_all') || $user->hasPermission('cases.view_assigned'), 403);

        $cases = ServiceCase::query()->visibleTo($user)->with(['client', 'service', 'owner', 'preparer'])->latest();
        if ($status = $request->query('status')) {
            $cases->where('status', $status);
        }
        if ($year = $request->query('tax_year')) {
            $cases->where('tax_year', $year);
        }
        if ($search = trim((string) $request->query('q'))) {
            $cases->where(function ($query) use ($search) {
                $query->where('case_no', 'like', '%'.$search.'%')
                    ->orWhere('title', 'like', '%'.$search.'%')
                    ->orWhereHas('client', fn ($client) => $client->where('legal_name', 'like', '%'.$search.'%')->orWhere('client_no', 'like', '%'.$search.'%'));
            });
        }

        return view('cases.index', [
            'cases' => $cases->paginate(20)->withQueryString(),
            'statuses' => CaseStatus::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->hasPermission('cases.create'), 403);

        return view('cases.form', [
            'clients' => Client::query()->where('status', 'active')->orderBy('legal_name')->get(),
            'services' => Service::query()->where('active', true)->with('currentFee')->orderBy('name')->get(),
            'selectedClient' => $request->query('client'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('cases.create'), 403);
        $data = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'service_id' => ['required', 'exists:services,id'],
            'tax_year' => ['required', 'string', 'max:12'],
            'title' => ['required', 'string', 'max:180'],
            'priority' => ['required', Rule::in(['low', 'normal', 'high', 'urgent'])],
            'target_on' => ['nullable', 'date'],
        ]);

        $service = Service::query()->with(['currentFee', 'templates.items'])->findOrFail($data['service_id']);
        $fee = $service->currentFee;
        if (! $fee) {
            return back()->withInput()->with('error', 'This service has no current fee. Add a fee version first.');
        }

        $owner = $request->user()->employee?->id;
        $case = ServiceCase::query()->create([
            'case_no' => Sequence::next('case', 'CS'),
            'client_id' => $data['client_id'],
            'service_id' => $service->id,
            'fee_version_id' => $fee->id,
            'tax_year' => $data['tax_year'],
            'title' => $data['title'],
            'status' => CaseStatus::Open,
            'priority' => $data['priority'],
            'owner_employee_id' => $owner,
            'opened_on' => now()->toDateString(),
            'target_on' => $data['target_on'] ?? now()->addDays($service->turnaround_days)->toDateString(),
            'standard_fee' => $fee->amount,
            'discount_amount' => '0.00',
            'net_charge' => $fee->amount,
            'currency' => $fee->currency,
        ]);

        $template = $service->templates->firstWhere('active', true);
        if ($template instanceof ChecklistTemplate) {
            foreach ($template->items as $item) {
                CaseChecklistItem::query()->create([
                    'case_id' => $case->id,
                    'label' => $item->label,
                    'required' => $item->required,
                    'status' => 'missing',
                    'sort' => $item->sort,
                ]);
            }
        }

        foreach (['Collect and verify documents', 'Prepare draft', 'Technical review'] as $title) {
            Task::query()->create([
                'task_no' => Sequence::next('task', 'TSK'),
                'case_id' => $case->id,
                'title' => $title,
                'assignee_employee_id' => $owner,
                'assigned_by' => $request->user()->id,
                'status' => 'open',
                'priority' => $data['priority'],
                'due_on' => $case->target_on,
            ]);
        }

        CaseActivity::query()->create([
            'case_id' => $case->id,
            'user_id' => $request->user()->id,
            'event' => 'opened',
            'summary' => 'Case opened. Standard fee '.Money::format($fee->amount).' snapshotted from fee version '.$fee->version.'.',
            'created_at' => now(),
        ]);

        return redirect()->route('cases.show', $case)->with('status', 'Case '.$case->case_no.' opened.');
    }

    public function show(ServiceCase $serviceCase): View
    {
        $user = auth()->user();
        abort_unless($user->hasPermission('cases.view_all') || ($user->hasPermission('cases.view_assigned') && $serviceCase->involves($user)), 403);

        $serviceCase->load([
            'client', 'service', 'feeVersion', 'owner', 'preparer', 'reviewer', 'checklist',
            'activities.user', 'tasks.assignee', 'documents.uploader', 'discountRequests.requester',
            'discountRequests.decider', 'invoices.receipts', 'attributionSets.lines.employee',
        ]);

        return view('cases.show', [
            'case' => $serviceCase,
            'employees' => Employee::query()->whereIn('status', ['active', 'probation'])->orderBy('first_name')->get(),
            'statuses' => CaseStatus::cases(),
            'workpapers' => $user->hasPermission('cases.view_workpapers'),
        ]);
    }

    public function update(Request $request, ServiceCase $serviceCase): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('cases.update') || $request->user()->hasPermission('cases.prepare'), 403);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'priority' => ['required', Rule::in(['low', 'normal', 'high', 'urgent'])],
            'target_on' => ['nullable', 'date'],
            'delay_reason' => ['nullable', 'string', 'max:255'],
            'working_papers' => ['nullable', 'array'],
            'working_papers.*' => ['nullable', 'string', 'max:200'],
        ]);

        if (! $request->user()->hasPermission('cases.view_workpapers')) {
            unset($data['working_papers']);
        }

        $serviceCase->update($data);

        return back()->with('status', 'Case details saved. The fee snapshot was not changed.');
    }

    public function assign(Request $request, ServiceCase $serviceCase, CaseWorkflow $workflow): RedirectResponse
    {
        $data = $request->validate([
            'owner_employee_id' => ['nullable', 'exists:employees,id'],
            'preparer_employee_id' => ['nullable', 'exists:employees,id'],
            'reviewer_employee_id' => ['nullable', 'exists:employees,id'],
        ]);

        $workflow->assign(
            $serviceCase,
            $request->user(),
            $data['owner_employee_id'] ?? null,
            $data['preparer_employee_id'] ?? null,
            $data['reviewer_employee_id'] ?? null,
        );

        return back()->with('status', 'Assignments saved.');
    }

    public function checklist(Request $request, ServiceCase $serviceCase, CaseChecklistItem $item): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('cases.prepare') || $request->user()->hasPermission('cases.review'), 403);
        abort_unless($item->case_id === $serviceCase->id, 404);
        $data = $request->validate([
            'status' => ['required', Rule::in(['missing', 'received', 'verified', 'not_applicable'])],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
        $item->update($data + ['updated_by' => $request->user()->id]);

        return back()->with('status', 'Checklist updated.');
    }

    public function transition(Request $request, ServiceCase $serviceCase, CaseWorkflow $workflow): RedirectResponse
    {
        $data = $request->validate([
            'to' => ['required', 'string', 'max:40'],
            'reason' => ['nullable', 'string', 'max:2000'],
            'comment' => ['nullable', 'string', 'max:2000'],
            'filing_channel' => ['nullable', 'string', 'max:40'],
            'filing_date' => ['nullable', 'date'],
            'filing_reference' => ['nullable', 'string', 'max:120'],
            'filing_waived_reason' => ['nullable', 'string', 'max:2000'],
        ]);

        $workflow->transition($serviceCase, $request->user(), $data['to'], $data);

        return back()->with('status', 'Case moved to '.str_replace('_', ' ', $data['to']).'.');
    }

    public function note(Request $request, ServiceCase $serviceCase): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('cases.view_workpapers') || $request->user()->hasPermission('cases.prepare'), 403);
        $data = $request->validate([
            'summary' => ['required', 'string', 'max:2000'],
            'visibility' => ['required', Rule::in(['internal', 'client'])],
        ]);

        CaseActivity::query()->create([
            'case_id' => $serviceCase->id,
            'user_id' => $request->user()->id,
            'event' => $data['visibility'] === 'internal' ? 'note.internal' : 'note.client',
            'summary' => $data['summary'],
            'created_at' => now(),
        ]);

        return back()->with('status', 'Note added to the case history.');
    }
}
