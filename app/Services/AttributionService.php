<?php

namespace App\Services;

use App\Enums\CaseStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\AttributionSet;
use App\Models\Employee;
use App\Models\ServiceCase;
use App\Models\User;
use App\Support\Money;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

final class AttributionService
{
    /**
     * @param  array<int, array{employee_id: int, percentage: string}>  $lines
     */
    public function finalize(ServiceCase $case, User $user, array $lines, ?string $reason = null): AttributionSet
    {
        if (! $case->service?->credit_enabled) {
            throw new BusinessRuleException('This service is not included in performance credit.');
        }

        if ($case->status !== CaseStatus::Completed) {
            throw new BusinessRuleException('Service credit is finalized only after the case is completed and reviewed.');
        }

        $existing = $case->attributionSets()->where('status', 'finalized')->first();
        if ($existing && ! $user->hasPermission('attribution.adjust')) {
            AuditLogger::record('attribution.adjust_denied', $existing, 'An attempt was made to change finalized service credit.');
            throw new AuthorizationException('Finalized service credit cannot be changed.');
        }

        if ($existing && blank($reason)) {
            throw new BusinessRuleException('A reason is required to adjust finalized service credit.');
        }

        $clean = [];
        foreach ($lines as $line) {
            $employeeId = (int) ($line['employee_id'] ?? 0);
            $percentage = (string) ($line['percentage'] ?? '');
            if ($employeeId === 0 || $percentage === '') {
                continue;
            }
            if (! preg_match('/^\d{1,3}(\.\d{1,2})?$/', $percentage)) {
                throw new BusinessRuleException('Allocation percentages must be numbers with up to two decimal places.');
            }
            $percentage = Money::of($percentage);
            if (Money::cmp($percentage, '0') <= 0) {
                throw new BusinessRuleException('Each allocation must be greater than zero.');
            }
            $clean[] = ['employee_id' => $employeeId, 'percentage' => $percentage];
        }

        if ($clean === []) {
            throw new BusinessRuleException('Add at least one employee allocation.');
        }

        $ids = array_column($clean, 'employee_id');
        if (count($ids) !== count(array_unique($ids))) {
            throw new BusinessRuleException('An employee cannot be allocated twice on the same service.');
        }

        if (Employee::query()->whereIn('id', $ids)->whereIn('status', ['active', 'probation', 'exited'])->count() !== count($ids)) {
            throw new BusinessRuleException('One or more employees could not be found.');
        }

        $sum = '0.00';
        foreach ($clean as $line) {
            $sum = Money::add($sum, $line['percentage']);
        }

        if (Money::cmp($sum, '100') > 0) {
            throw new BusinessRuleException('Allocation percentages cannot exceed 100%.');
        }

        $exception = Money::cmp($sum, '100') !== 0;
        if ($exception && (! $user->hasPermission('attribution.adjust') || blank($reason))) {
            throw new BusinessRuleException('Allocation percentages must total 100%.');
        }

        if (! $user->hasPermission('attribution.finalize') && ! $user->hasPermission('attribution.adjust')) {
            throw new AuthorizationException('You cannot finalize service credit.');
        }

        return DB::transaction(function () use ($case, $user, $clean, $sum, $exception, $reason, $existing) {
            if ($existing) {
                $existing->update([
                    'status' => 'reversed',
                    'reversal_reason' => $reason,
                    'reversed_by' => $user->id,
                ]);
            }

            $pool = Money::of($case->standard_fee);
            $running = '0.00';
            $last = count($clean) - 1;
            $computed = [];
            foreach ($clean as $index => $line) {
                if (! $exception && $index === $last) {
                    $credit = Money::sub($pool, $running);
                } else {
                    $credit = Money::percentOf($pool, $line['percentage']);
                    $running = Money::add($running, $credit);
                }
                if (Money::cmp($credit, '0') < 0) {
                    throw new BusinessRuleException('Credit amounts cannot be negative.');
                }
                $computed[] = $line + ['credit_amount' => $credit];
            }

            $totalCredit = '0.00';
            foreach ($computed as $line) {
                $totalCredit = Money::add($totalCredit, $line['credit_amount']);
            }

            if (Money::cmp($totalCredit, $pool) > 0) {
                throw new BusinessRuleException('Total employee credit cannot exceed the standard service value.');
            }

            $set = AttributionSet::query()->create([
                'case_id' => $case->id,
                'status' => 'finalized',
                'total_percent' => $sum,
                'total_credit' => $totalCredit,
                'credit_pool' => $pool,
                'exception_reason' => $exception ? $reason : null,
                'created_by' => $user->id,
                'finalized_by' => $user->id,
                'finalized_at' => now(),
            ]);

            foreach ($computed as $line) {
                $set->lines()->create([
                    'employee_id' => $line['employee_id'],
                    'percentage' => $line['percentage'],
                    'credit_amount' => $line['credit_amount'],
                ]);
            }

            AuditLogger::record(
                $existing ? 'attribution.adjusted' : 'attribution.finalized',
                $set,
                'Service credit '.$totalCredit.' allocated from standard value '.$pool.'. Discount was not applied to credit.',
            );

            return $set->load('lines.employee');
        });
    }
}
