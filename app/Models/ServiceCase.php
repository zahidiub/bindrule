<?php

namespace App\Models;

use App\Enums\CaseStatus;
use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class ServiceCase extends Model
{
    use RecordsAudit;

    protected $fillable = [
        'case_no', 'client_id', 'service_id', 'fee_version_id', 'tax_year', 'title', 'status',
        'priority', 'owner_employee_id', 'preparer_employee_id', 'reviewer_employee_id',
        'opened_on', 'target_on', 'completed_on', 'delay_reason', 'standard_fee', 'discount_amount',
        'net_charge', 'currency', 'filing_channel', 'filing_date', 'filing_reference',
        'filing_waived_reason', 'client_confirmed_at', 'client_confirmed_by', 'review_status',
        'cancelled_reason', 'reopened_from_id', 'working_papers',
    ];

    protected $hidden = ['working_papers'];

    protected function casts(): array
    {
        return [
            'status' => CaseStatus::class,
            'opened_on' => 'date',
            'target_on' => 'date',
            'completed_on' => 'date',
            'filing_date' => 'date',
            'client_confirmed_at' => 'datetime',
            'standard_fee' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'net_charge' => 'decimal:2',
            'working_papers' => 'encrypted:array',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function feeVersion(): BelongsTo
    {
        return $this->belongsTo(ServiceFeeVersion::class, 'fee_version_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'owner_employee_id');
    }

    public function preparer(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'preparer_employee_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'reviewer_employee_id');
    }

    public function checklist(): HasMany
    {
        return $this->hasMany(CaseChecklistItem::class, 'case_id')->orderBy('sort');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(CaseActivity::class, 'case_id')->latest('id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'case_id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function discountRequests(): HasMany
    {
        return $this->hasMany(DiscountRequest::class, 'case_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'case_id');
    }

    public function attributionSets(): HasMany
    {
        return $this->hasMany(AttributionSet::class, 'case_id');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasPermission('cases.view_all')) {
            return $query;
        }

        $employeeId = $user->employee?->id;
        if (! $employeeId) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $inner) use ($employeeId) {
            $inner->where('owner_employee_id', $employeeId)
                ->orWhere('preparer_employee_id', $employeeId)
                ->orWhere('reviewer_employee_id', $employeeId)
                ->orWhereHas('tasks', fn (Builder $tasks) => $tasks->where('assignee_employee_id', $employeeId));
        });
    }

    public function involves(User $user): bool
    {
        $employeeId = $user->employee?->id;
        if (! $employeeId) {
            return false;
        }

        return in_array($employeeId, [
            $this->owner_employee_id,
            $this->preparer_employee_id,
            $this->reviewer_employee_id,
        ], true) || $this->tasks()->where('assignee_employee_id', $employeeId)->exists();
    }
}
