<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\DiscountPolicy;
use App\Models\DiscountRequest;
use App\Models\ServiceCase;
use App\Models\User;
use App\Support\Money;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

final class DiscountService
{
    public function request(ServiceCase $case, User $requester, string $percent, string $reason): DiscountRequest
    {
        if (! preg_match('/^\d{1,3}(\.\d{1,2})?$/', $percent)) {
            throw new BusinessRuleException('Enter a discount percentage with up to two decimal places.');
        }

        $percent = Money::of($percent);
        if (Money::cmp($percent, '0') < 0 || Money::cmp($percent, '100') > 0) {
            throw new BusinessRuleException('Discount percent must be between 0 and 100.');
        }

        if ($case->discountRequests()->where('status', 'pending')->exists()) {
            throw new BusinessRuleException('A discount request is already pending for this case.');
        }

        $amount = Money::percentOf($case->standard_fee, $percent);
        if (Money::cmp($amount, $case->standard_fee) > 0) {
            throw new BusinessRuleException('Discount cannot exceed the standard fee.');
        }

        $band = DiscountPolicy::band($percent);
        $auto = $band->contains(fn (DiscountPolicy $policy) => $policy->auto_approve);
        $needsJustification = $band->contains(fn (DiscountPolicy $policy) => $policy->justification_required);
        if ($needsJustification && strlen(trim($reason)) < 20) {
            throw new BusinessRuleException('Discounts in this band need a documented justification of at least 20 characters.');
        }

        return DB::transaction(function () use ($case, $requester, $percent, $amount, $reason, $auto) {
            $request = DiscountRequest::query()->create([
                'case_id' => $case->id,
                'requester_id' => $requester->id,
                'percent' => $percent,
                'amount' => $amount,
                'reason' => $reason,
                'status' => $auto ? 'approved' : 'pending',
                'decided_at' => $auto ? now() : null,
                'decision_notes' => $auto ? 'Within the no-approval band.' : null,
            ]);

            if ($auto) {
                $this->apply($case, $request);
            } else {
                AuditLogger::record('discount.requested', $request, 'Discount of '.$percent.'% requested.');
            }

            return $request;
        });
    }

    public function decide(DiscountRequest $request, User $approver, string $decision, ?string $notes): DiscountRequest
    {
        if ($request->status !== 'pending') {
            throw new BusinessRuleException('This discount request has already been decided.');
        }

        if (! in_array($decision, ['approved', 'rejected', 'returned'], true)) {
            throw new BusinessRuleException('Choose approve, reject, or return.');
        }

        if (! $approver->hasPermission('discounts.approve')) {
            throw new AuthorizationException('You cannot approve discounts.');
        }

        if (config('security.separation_of_duties') && $request->requester_id === $approver->id) {
            AuditLogger::record('discount.self_approval_blocked', $request, 'Requester attempted to approve their own discount.');
            throw new AuthorizationException('You cannot approve your own discount request.');
        }

        $band = DiscountPolicy::band((string) $request->percent);
        if ($band->isNotEmpty() && ! $band->contains(fn (DiscountPolicy $policy) => $policy->auto_approve)) {
            $roleIds = $band->pluck('approver_role_id')->filter()->all();
            $inBand = $roleIds !== [] && $approver->roles()->whereIn('roles.id', $roleIds)->exists();
            if (! $inBand && ! $approver->hasRole('managing_partner')) {
                AuditLogger::record('discount.approval_denied', $request, 'Approver is outside the configured discount band.');
                throw new AuthorizationException('Your role is not authorized to approve this discount band.');
            }
        }

        if ($decision === 'approved' && $band->contains(fn (DiscountPolicy $policy) => $policy->justification_required) && strlen(trim((string) $notes)) < 10 && strlen(trim($request->reason)) < 20) {
            throw new BusinessRuleException('Record the justification before approving this discount.');
        }

        return DB::transaction(function () use ($request, $approver, $decision, $notes) {
            $request->update([
                'status' => $decision,
                'decided_by' => $approver->id,
                'decided_at' => now(),
                'decision_notes' => $notes,
            ]);

            if ($decision === 'approved') {
                $this->apply($request->serviceCase, $request);
            }

            AuditLogger::record('discount.'.$decision, $request, 'Discount '.$decision.'.');

            return $request->refresh();
        });
    }

    public function apply(ServiceCase $case, DiscountRequest $request): void
    {
        $net = Money::sub($case->standard_fee, $request->amount);
        if (Money::cmp($net, '0') < 0) {
            throw new BusinessRuleException('Discount cannot exceed the standard fee.');
        }

        $case->update([
            'discount_amount' => $request->amount,
            'net_charge' => $net,
        ]);

        $invoice = $case->invoices()->where('status', '!=', 'void')->latest('id')->first();
        if ($invoice && Money::cmp($invoice->amount_paid, '0') === 0) {
            $invoice->update([
                'discount_amount' => $request->amount,
                'net_charge' => $net,
            ]);
            $invoice->recalculate();
        }
    }
}
