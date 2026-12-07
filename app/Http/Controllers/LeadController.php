<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Employee;
use App\Models\Lead;
use App\Models\Service;
use App\Support\SensitiveValue;
use App\Support\Sequence;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LeadController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->hasPermission('leads.view'), 403);

        return view('leads.index', [
            'leads' => Lead::query()->with(['service', 'owner'])->latest()->paginate(20),
            'services' => Service::query()->where('active', true)->orderBy('name')->get(),
            'employees' => Employee::query()->whereIn('status', ['active', 'probation'])->orderBy('first_name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('leads.manage'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'source' => ['required', Rule::in(['walk_in', 'telephone', 'referral', 'website', 'campaign'])],
            'interested_service_id' => ['nullable', 'exists:services,id'],
            'owner_employee_id' => ['nullable', 'exists:employees,id'],
            'follow_up_on' => ['nullable', 'date'],
            'outcome_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        Lead::query()->create($data + [
            'lead_no' => Sequence::next('lead', 'LD'),
            'status' => 'new',
        ]);

        return back()->with('status', 'Lead captured.');
    }

    public function update(Request $request, Lead $lead): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('leads.manage'), 403);
        $data = $request->validate([
            'status' => ['required', Rule::in(['new', 'contacted', 'qualified', 'converted', 'lost', 'deferred'])],
            'follow_up_on' => ['nullable', 'date'],
            'outcome_notes' => ['nullable', 'string', 'max:2000'],
            'owner_employee_id' => ['nullable', 'exists:employees,id'],
        ]);
        $lead->update($data);

        return back()->with('status', 'Lead updated.');
    }

    public function convert(Request $request, Lead $lead): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('clients.create'), 403);
        if ($lead->client_id) {
            return redirect()->route('clients.show', $lead->client_id);
        }

        $client = Client::query()->create([
            'client_no' => Sequence::next('client', 'CL'),
            'type' => 'individual',
            'legal_name' => $lead->name,
            'email' => $lead->email,
            'phone' => $lead->phone,
            'phone_hash' => SensitiveValue::hash($lead->phone),
            'source' => $lead->source,
            'owner_employee_id' => $lead->owner_employee_id,
            'status' => 'active',
        ]);
        $lead->update(['client_id' => $client->id, 'status' => 'converted']);

        return redirect()->route('clients.show', $client)->with('status', 'Lead converted to '.$client->client_no.'.');
    }
}
