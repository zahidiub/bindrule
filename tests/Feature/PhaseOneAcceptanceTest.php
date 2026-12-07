<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Document;
use App\Models\Employee;
use App\Models\Service;
use App\Models\ServiceCase;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PhaseOneAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_discount_does_not_reduce_credit_and_allocation_must_total_100(): void
    {
        $partner = $this->userWithRole('managing_partner');
        $operations = $this->userWithRole('operations_manager');
        $preparer = Employee::query()->create([
            'employee_no' => 'EMP-'.Str::upper(Str::random(4)),
            'first_name' => 'Amina',
            'last_name' => 'Preparer',
            'employment_type' => 'permanent',
            'status' => 'active',
            'joining_date' => now()->toDateString(),
        ]);
        $reviewer = Employee::query()->create([
            'employee_no' => 'EMP-'.Str::upper(Str::random(4)),
            'first_name' => 'Bilal',
            'last_name' => 'Reviewer',
            'employment_type' => 'permanent',
            'status' => 'active',
            'joining_date' => now()->toDateString(),
        ]);

        $this->actingAs($operations)->post(route('clients.store'), [
            'type' => 'individual',
            'legal_name' => 'Ayesha Khan',
            'source' => 'walk_in',
            'confirm_duplicate' => '0',
        ])->assertRedirect();

        $service = Service::query()->where('code', 'FRL-RET')->firstOrFail();
        $this->actingAs($operations)->post(route('cases.store'), [
            'client_id' => 1,
            'service_id' => $service->id,
            'tax_year' => '2026',
            'title' => 'Freelancer return 2026',
            'priority' => 'normal',
        ])->assertRedirect();

        $case = ServiceCase::query()->firstOrFail();
        $this->assertSame('5000.00', Money::of($case->standard_fee));

        $this->actingAs($partner)->post(route('cases.assign', $case), [
            'owner_employee_id' => $operations->employee->id,
            'preparer_employee_id' => $preparer->id,
            'reviewer_employee_id' => $reviewer->id,
        ])->assertRedirect();

        foreach ($case->checklist()->where('required', true)->get() as $item) {
            $this->actingAs($partner)->post(route('cases.checklist', [$case, $item]), [
                'status' => 'received',
            ])->assertRedirect();
        }

        foreach ([
            ['to' => 'in_preparation'],
            ['to' => 'in_review'],
            ['to' => 'pending_client_confirmation', 'comment' => 'Review approved.'],
            ['to' => 'ready_to_file', 'comment' => 'Client confirmed by phone.'],
            ['to' => 'filed', 'filing_channel' => 'IRIS', 'filing_date' => now()->toDateString(), 'filing_reference' => 'ACK-100'],
            ['to' => 'completed'],
        ] as $step) {
            $this->actingAs($partner)->post(route('cases.transition', $case), $step)->assertRedirect();
        }

        $this->actingAs($operations)->post(route('discounts.store', $case), [
            'percent' => '5',
            'reason' => 'Repeat client courtesy',
        ])->assertRedirect();

        $this->actingAs($operations)->post(route('discounts.decide', 1), [
            'decision' => 'approved',
            'decision_notes' => 'Trying to approve my own request',
        ])->assertForbidden();

        $this->actingAs($partner)->post(route('discounts.decide', 1), [
            'decision' => 'rejected',
            'decision_notes' => 'Replace this with the agreed twenty percent.',
        ])->assertRedirect();

        $this->actingAs($operations)->post(route('discounts.store', $case), [
            'percent' => '20',
            'reason' => 'Agreed fee reduction for a referred family return.',
        ])->assertRedirect();

        $this->actingAs($partner)->post(route('discounts.decide', 2), [
            'decision' => 'approved',
            'decision_notes' => 'Approved within partner authority.',
        ])->assertRedirect();

        $case->refresh();
        $this->assertSame('1000.00', Money::of($case->discount_amount));
        $this->assertSame('4000.00', Money::of($case->net_charge));
        $this->assertSame('5000.00', Money::of($case->standard_fee));

        $this->actingAs($partner)->post(route('attribution.store', $case), [
            'lines' => [
                ['employee_id' => $preparer->id, 'percentage' => '70'],
                ['employee_id' => $reviewer->id, 'percentage' => '20'],
                ['employee_id' => $operations->employee->id, 'percentage' => '10'],
            ],
        ])->assertRedirect();

        $case->load('attributionSets.lines');
        $credits = $case->attributionSets->first()->lines->pluck('credit_amount', 'employee_id');
        $this->assertSame('3500.00', Money::of($credits[$preparer->id]));
        $this->assertSame('1000.00', Money::of($credits[$reviewer->id]));
        $this->assertSame('500.00', Money::of($credits[$operations->employee->id]));

        $this->actingAs($partner)->post(route('attribution.store', $case), [
            'lines' => [
                ['employee_id' => $preparer->id, 'percentage' => '70'],
                ['employee_id' => $reviewer->id, 'percentage' => '40'],
            ],
            'reason' => 'Too much',
        ])->assertRedirect()->assertSessionHas('error');

        $lead = $this->userWithRole('tax_lead');
        $this->actingAs($lead)->post(route('attribution.store', $case), [
            'lines' => [
                ['employee_id' => $preparer->id, 'percentage' => '100'],
            ],
            'reason' => 'Should be blocked',
        ])->assertForbidden();

        $this->assertTrue(AuditLog::query()->where('action', 'attribution.adjust_denied')->exists());
        $this->assertTrue(AuditLog::query()->where('action', 'discount.self_approval_blocked')->exists());
    }

    public function test_partial_receipts_fee_history_and_workpaper_restrictions(): void
    {
        $partner = $this->userWithRole('managing_partner');
        $finance = $this->userWithRole('finance_officer');

        $this->actingAs($partner)->post(route('clients.store'), [
            'type' => 'individual',
            'legal_name' => 'Hassan Ali',
            'source' => 'telephone',
        ])->assertRedirect();

        $service = Service::query()->where('code', 'SAL-RET')->firstOrFail();
        $this->actingAs($partner)->post(route('cases.store'), [
            'client_id' => 1,
            'service_id' => $service->id,
            'tax_year' => '2026',
            'title' => 'Salaried return',
            'priority' => 'normal',
        ])->assertRedirect();

        $case = ServiceCase::query()->firstOrFail();
        $this->actingAs($partner)->post(route('services.fees', $service), [
            'amount' => '4000',
            'effective_from' => now()->toDateString(),
        ])->assertRedirect();
        $this->assertSame('3000.00', Money::of($case->fresh()->standard_fee));

        $this->actingAs($partner)->post(route('invoices.store', $case))->assertRedirect();
        $invoice = $case->invoices()->firstOrFail();
        $this->assertSame('3000.00', Money::of($invoice->net_charge));

        $this->actingAs($finance)->post(route('receipts.store', $invoice), [
            'amount' => '1000',
            'method' => 'cash',
            'received_on' => now()->toDateString(),
        ])->assertRedirect();
        $this->assertSame('2000.00', Money::of($invoice->fresh()->balance));
        $this->assertSame('partial', $invoice->fresh()->status);

        Storage::fake('local');
        $this->actingAs($partner)->post(route('cases.documents.store', $case), [
            'file' => UploadedFile::fake()->create('cnic.pdf', 20, 'application/pdf'),
            'category' => 'identity',
            'classification' => 'confidential',
        ])->assertRedirect();

        $document = Document::query()->firstOrFail();
        $this->actingAs($finance)->get(route('cases.show', $case))
            ->assertOk()
            ->assertSee('hidden for your role');
        $this->actingAs($finance)->get(route('documents.download', $document))->assertForbidden();
        $this->assertTrue(AuditLog::query()->where('action', 'document.download_denied')->exists());
        $this->actingAs($partner)->get(route('documents.download', $document))->assertOk();
    }

    public function test_offboarding_disables_login_and_keeps_history(): void
    {
        $hr = $this->userWithRole('hr_officer');
        $consultant = $this->userWithRole('tax_consultant');

        $this->actingAs($hr)->post(route('employees.offboard', $consultant->employee))->assertRedirect();
        $this->post('/logout');
        $this->post('/login', [
            'email' => $consultant->email,
            'password' => 'Correct#Horse1',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertNotNull($consultant->employee->fresh());
        $this->assertSame('exited', $consultant->employee->fresh()->status);
    }
}
