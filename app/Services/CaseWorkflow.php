<?php

namespace App\Services;

use App\Enums\CaseStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\CaseActivity;
use App\Models\Employee;
use App\Models\ServiceCase;
use App\Models\User;
use App\Notifications\WorkNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

final class CaseWorkflow
{
    /**
     * @var array<string, array<int, string>>
     */
    private const TRANSITIONS = [
        'open' => ['in_preparation', 'waiting_for_client', 'cancelled'],
        'waiting_for_client' => ['in_preparation', 'cancelled'],
        'in_preparation' => ['waiting_for_client', 'in_review', 'cancelled'],
        'in_review' => ['changes_requested', 'pending_client_confirmation', 'cancelled'],
        'changes_requested' => ['in_preparation', 'cancelled'],
        'pending_client_confirmation' => ['ready_to_file', 'in_review', 'cancelled'],
        'ready_to_file' => ['filed', 'completed', 'cancelled'],
        'filed' => ['completed', 'cancelled'],
        'completed' => ['reopened'],
        'reopened' => ['in_preparation', 'cancelled'],
        'cancelled' => [],
    ];

    /**
     * @param  array<string, mixed>  $payload
     */
    public function transition(ServiceCase $case, User $user, string $to, array $payload = []): ServiceCase
    {
        $from = $case->status->value;
        if (! in_array($to, self::TRANSITIONS[$from] ?? [], true)) {
            throw new BusinessRuleException('This case cannot move from '.$case->status->label().' to '.str_replace('_', ' ', $to).'.');
        }

        $this->authorize($case, $user, $to);
        $this->guard($case, $user, $to, $payload);

        return DB::transaction(function () use ($case, $user, $to, $payload, $from) {
            $attributes = ['status' => $to];

            if ($to === CaseStatus::WaitingForClient->value) {
                $attributes['delay_reason'] = $payload['reason'] ?? null;
            }

            if ($to === CaseStatus::PendingClientConfirmation->value) {
                $attributes['review_status'] = 'approved';
            }

            if ($to === CaseStatus::ChangesRequested->value) {
                $attributes['review_status'] = 'changes_requested';
            }

            if ($to === CaseStatus::ReadyToFile->value) {
                $attributes['client_confirmed_at'] = now();
                $attributes['client_confirmed_by'] = $user->id;
            }

            if ($to === CaseStatus::Filed->value) {
                $attributes['filing_channel'] = $payload['filing_channel'] ?? null;
                $attributes['filing_date'] = $payload['filing_date'] ?? null;
                $attributes['filing_reference'] = $payload['filing_reference'] ?? null;
            }

            if ($to === CaseStatus::Completed->value) {
                $attributes['completed_on'] = now()->toDateString();
                if (($payload['filing_waived_reason'] ?? null) && ! $case->filing_reference) {
                    $attributes['filing_waived_reason'] = $payload['filing_waived_reason'];
                }
            }

            if ($to === CaseStatus::Cancelled->value) {
                $attributes['cancelled_reason'] = $payload['reason'] ?? null;
                $attributes['completed_on'] = null;
            }

            if ($to === CaseStatus::Reopened->value) {
                $attributes['completed_on'] = null;
                $attributes['review_status'] = null;
            }

            $case->update($attributes);

            if ($to === CaseStatus::Cancelled->value) {
                $case->attributionSets()->where('status', 'finalized')->update([
                    'status' => 'reversed',
                    'reversal_reason' => 'Case cancelled: '.($payload['reason'] ?? ''),
                    'reversed_by' => $user->id,
                ]);
            }

            CaseActivity::query()->create([
                'case_id' => $case->id,
                'user_id' => $user->id,
                'event' => 'status.'.$to,
                'summary' => 'Status changed from '.str_replace('_', ' ', $from).' to '.str_replace('_', ' ', $to).'.',
                'meta' => array_filter([
                    'reason' => $payload['reason'] ?? $payload['comment'] ?? $payload['filing_waived_reason'] ?? null,
                    'filing_reference' => $payload['filing_reference'] ?? null,
                ]),
                'created_at' => now(),
            ]);

            return $case->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function guard(ServiceCase $case, User $user, string $to, array $payload): void
    {
        if (in_array($to, [CaseStatus::WaitingForClient->value, CaseStatus::Cancelled->value, CaseStatus::Reopened->value, CaseStatus::ChangesRequested->value], true)) {
            if (strlen(trim((string) ($payload['reason'] ?? $payload['comment'] ?? ''))) < 3) {
                throw new BusinessRuleException('A reason is required for this step.');
            }
        }

        if ($to === CaseStatus::InReview->value) {
            if (! $case->preparer_employee_id || ! $case->reviewer_employee_id) {
                throw new BusinessRuleException('Assign a preparer and a reviewer before submitting for review.');
            }
            if (! config('security.allow_self_review') && $case->preparer_employee_id === $case->reviewer_employee_id) {
                throw new BusinessRuleException('The reviewer must be a different person from the preparer.');
            }
            $missing = $case->checklist()->where('required', true)->whereNotIn('status', ['received', 'verified', 'not_applicable'])->exists();
            if ($missing) {
                throw new BusinessRuleException('Required checklist items must be received, verified, or marked not applicable.');
            }
        }

        if ($to === CaseStatus::PendingClientConfirmation->value && strlen(trim((string) ($payload['comment'] ?? ''))) < 3) {
            throw new BusinessRuleException('Record the review conclusion before approving the draft.');
        }

        if ($to === CaseStatus::ReadyToFile->value && strlen(trim((string) ($payload['comment'] ?? ''))) < 3) {
            throw new BusinessRuleException('Record how client confirmation was obtained.');
        }

        if ($to === CaseStatus::Filed->value) {
            if (blank($payload['filing_reference'] ?? null) || blank($payload['filing_date'] ?? null) || blank($payload['filing_channel'] ?? null)) {
                throw new BusinessRuleException('Filing needs a channel, date, and acknowledgement reference.');
            }
        }

        if ($to === CaseStatus::Completed->value && $case->status === CaseStatus::ReadyToFile && blank($payload['filing_waived_reason'] ?? null) && blank($case->filing_reference)) {
            throw new BusinessRuleException('Record filing evidence, or a reason why the return was not filed.');
        }

        if ($to === CaseStatus::InReview->value && $case->reviewer) {
            $case->reviewer->user?->notify(new WorkNotification(
                'Case ready for review',
                $case->case_no.' is waiting for technical review.',
                route('cases.show', $case),
            ));
        }
    }

    private function authorize(ServiceCase $case, User $user, string $to): void
    {
        if (! $user->hasPermission('cases.view_all') && ! $case->involves($user)) {
            throw new AuthorizationException('This case is not assigned to you.');
        }

        $permission = match ($to) {
            'cancelled' => 'cases.cancel',
            'completed', 'reopened' => 'cases.close',
            'changes_requested', 'pending_client_confirmation' => 'cases.review',
            default => 'cases.prepare',
        };

        if (! $user->hasPermission($permission) && ! ($permission === 'cases.prepare' && $user->hasPermission('cases.assign'))) {
            throw new AuthorizationException('You cannot perform this workflow step.');
        }

        if ($to === 'pending_client_confirmation' || $to === 'changes_requested') {
            $employeeId = $user->employee?->id;
            if ($case->reviewer_employee_id && $employeeId !== $case->reviewer_employee_id && ! $user->hasPermission('cases.view_all')) {
                throw new AuthorizationException('Only the assigned reviewer can decide this review.');
            }
        }
    }

    public function assign(ServiceCase $case, User $user, ?int $ownerId, ?int $preparerId, ?int $reviewerId): ServiceCase
    {
        if (! $user->hasPermission('cases.assign')) {
            throw new AuthorizationException('You cannot assign this case.');
        }

        foreach ([$ownerId, $preparerId, $reviewerId] as $id) {
            if ($id && ! Employee::query()->whereKey($id)->whereIn('status', ['active', 'probation'])->exists()) {
                throw new BusinessRuleException('Assignments must be active employees.');
            }
        }

        if ($preparerId && $reviewerId && $preparerId === $reviewerId && ! config('security.allow_self_review')) {
            throw new BusinessRuleException('The reviewer must be a different person from the preparer.');
        }

        $case->update([
            'owner_employee_id' => $ownerId,
            'preparer_employee_id' => $preparerId,
            'reviewer_employee_id' => $reviewerId,
        ]);

        CaseActivity::query()->create([
            'case_id' => $case->id,
            'user_id' => $user->id,
            'event' => 'assigned',
            'summary' => 'Case assignments updated.',
            'meta' => [
                'owner_employee_id' => $ownerId,
                'preparer_employee_id' => $preparerId,
                'reviewer_employee_id' => $reviewerId,
            ],
            'created_at' => now(),
        ]);

        foreach ([$ownerId, $preparerId, $reviewerId] as $id) {
            $employee = $id ? Employee::query()->find($id) : null;
            $employee?->user?->notify(new WorkNotification(
                'Case assignment',
                'You were assigned on '.$case->case_no.'.',
                route('cases.show', $case),
            ));
        }

        return $case->refresh();
    }
}
