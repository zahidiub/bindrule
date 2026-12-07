<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PerformanceReview extends Model
{
    use RecordsAudit;

    protected $fillable = [
        'employee_id', 'reviewer_id', 'period_start', 'period_end', 'productivity', 'quality',
        'timeliness', 'client_service', 'conduct', 'weights', 'total_score', 'rating', 'comments',
        'status', 'finalized_at',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'productivity' => 'decimal:2',
            'quality' => 'decimal:2',
            'timeliness' => 'decimal:2',
            'client_service' => 'decimal:2',
            'conduct' => 'decimal:2',
            'weights' => 'array',
            'total_score' => 'decimal:2',
            'finalized_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
