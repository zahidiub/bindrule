<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientTaxProfile;
use App\Models\Communication;
use App\Models\Employee;
use App\Services\AuditLogger;
use App\Support\SensitiveValue;
use App\Support\Sequence;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('clients.view'), 403);

        $query = Client::query()->with('owner')->latest();
        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($inner) use ($search, $request) {
                $inner->where('legal_name', 'like', '%'.$search.'%')
                    ->orWhere('client_no', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
                $hash = SensitiveValue::hash($search);
                if ($hash && $request->user()->hasPermission('clients.view_sensitive')) {
                    $inner->orWhere('identifier_hash', $hash);
                }
            });
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return view('clients.index', [
            'clients' => $query->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        abort_unless(auth()->user()->hasPermission('clients.create'), 403);

        return view('clients.form', [
            'client' => new Client(['type' => 'individual', 'status' => 'active']),
            'employees' => Employee::query()->whereIn('status', ['active', 'probation'])->orderBy('first_name')->get(),
            'duplicates' => collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('clients.create'), 403);
        $data = $this->validated($request);
        $duplicates = $this->duplicates($data);
        if ($duplicates->isNotEmpty() && ! $request->boolean('confirm_duplicate')) {
            return back()->withInput()->with('error', 'A possible duplicate client was found: '.$duplicates->pluck('client_no')->join(', ').'. Submit again to confirm a separate profile.');
        }

        $client = Client::query()->create($data + [
            'client_no' => Sequence::next('client', 'CL'),
            'consent_at' => $request->boolean('consent') ? now() : null,
            'privacy_notice_at' => $request->boolean('privacy_notice') ? now() : null,
        ]);
        $this->saveTaxProfile($request, $client);

        return redirect()->route('clients.show', $client)->with('status', 'Client '.$client->client_no.' registered.');
    }

    public function show(Client $client): View
    {
        abort_unless(auth()->user()->hasPermission('clients.view'), 403);
        $client->load(['owner', 'taxProfile', 'cases.service', 'communications.author', 'appointments.employee', 'invoices']);

        return view('clients.show', ['client' => $client]);
    }

    public function edit(Client $client): View
    {
        abort_unless(auth()->user()->hasPermission('clients.update'), 403);

        return view('clients.form', [
            'client' => $client->load('taxProfile'),
            'employees' => Employee::query()->whereIn('status', ['active', 'probation'])->orderBy('first_name')->get(),
            'duplicates' => collect(),
        ]);
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('clients.update'), 403);
        $client->update($this->validated($request, $client));
        $this->saveTaxProfile($request, $client);

        return redirect()->route('clients.show', $client)->with('status', 'Client updated.');
    }

    public function deactivate(Client $client): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('clients.deactivate'), 403);
        $client->update(['status' => $client->status === 'active' ? 'inactive' : 'active']);

        return back()->with('status', 'Client status updated. Historical cases were kept.');
    }

    public function storeCommunication(Request $request, Client $client): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('clients.update') || $request->user()->hasPermission('leads.manage'), 403);
        $data = $request->validate([
            'channel' => ['required', Rule::in(['phone', 'email', 'walk_in', 'whatsapp', 'meeting'])],
            'direction' => ['required', Rule::in(['inbound', 'outbound', 'internal'])],
            'visibility' => ['required', Rule::in(['internal', 'client'])],
            'subject' => ['nullable', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        Communication::query()->create($data + [
            'client_id' => $client->id,
            'user_id' => $request->user()->id,
            'occurred_at' => now(),
        ]);

        return back()->with('status', 'Communication recorded.');
    }

    public function storeAppointment(Request $request, Client $client): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('clients.update') || $request->user()->hasPermission('leads.manage'), 403);
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'subject' => ['required', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $client->appointments()->create($data + ['status' => 'scheduled']);

        return back()->with('status', 'Appointment scheduled.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Client $client = null): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['individual', 'organization'])],
            'legal_name' => ['required', 'string', 'max:200'],
            'preferred_name' => ['nullable', 'string', 'max:200'],
            'identifier_type' => ['nullable', Rule::in(['cnic', 'passport', 'ntn', 'other'])],
            'identifier' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:80'],
            'preferred_contact' => ['nullable', Rule::in(['phone', 'email', 'whatsapp', 'in_person'])],
            'source' => ['nullable', Rule::in(['walk_in', 'telephone', 'referral', 'website', 'campaign'])],
            'referral_name' => ['nullable', 'string', 'max:160'],
            'owner_employee_id' => ['nullable', 'exists:employees,id'],
        ]);

        if (! $request->user()->hasPermission('clients.view_sensitive')) {
            unset($data['identifier'], $data['identifier_type']);
            if ($client) {
                $data['identifier'] = $client->identifier;
                $data['identifier_type'] = $client->identifier_type;
                $data['identifier_hash'] = $client->identifier_hash;
            }
        } else {
            $data['identifier_hash'] = SensitiveValue::hash($data['identifier'] ?? null);
            if ($data['identifier_hash']) {
                $clash = Client::query()->where('identifier_hash', $data['identifier_hash'])
                    ->when($client, fn ($query) => $query->whereKeyNot($client->id))
                    ->exists();
                if ($clash) {
                    abort(422, 'Another client already uses this identity number.');
                }
            }
        }

        $data['phone_hash'] = SensitiveValue::hash($data['phone'] ?? null);

        return $data;
    }

    private function saveTaxProfile(Request $request, Client $client): void
    {
        if (! $request->user()->hasPermission('clients.view_sensitive')) {
            return;
        }

        $data = $request->validate([
            'ntn' => ['nullable', 'string', 'max:30'],
            'filer_status' => ['nullable', 'string', 'max:30'],
            'tax_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        if (! filled($data['ntn'] ?? null) && ! filled($data['filer_status'] ?? null) && ! filled($data['tax_notes'] ?? null)) {
            return;
        }

        ClientTaxProfile::query()->updateOrCreate(
            ['client_id' => $client->id],
            [
                'ntn' => $data['ntn'] ?? null,
                'ntn_hash' => SensitiveValue::hash($data['ntn'] ?? null),
                'filer_status' => $data['filer_status'] ?? null,
                'notes' => $data['tax_notes'] ?? null,
            ],
        );
        AuditLogger::record('client.tax_profile_updated', $client, 'Tax profile updated. Identifier values are not stored in the audit log.');
    }

    private function duplicates(array $data)
    {
        return Client::query()->where(function ($query) use ($data) {
            $query->where('legal_name', $data['legal_name']);
            if (! empty($data['email'])) {
                $query->orWhere('email', $data['email']);
            }
            if (! empty($data['identifier_hash'])) {
                $query->orWhere('identifier_hash', $data['identifier_hash']);
            }
        })->limit(5)->get();
    }
}
