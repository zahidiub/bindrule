<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttributionSet extends Model
{
    use RecordsAudit;

    protected $fillable = [
        'case_id', 'status', 'total_percent', 'total_credit', 'credit_pool', 'exception_reason',
        'reversal_reason', 'created_by', 'finalized_by', 'finalized_at', 'reversed_by',
    ];

    protected function casts(): array
    {
        return [
            'total_percent' => 'decimal:2',
            'total_credit' => 'decimal:2',
            'credit_pool' => 'decimal:2',
            'finalized_at' => 'datetime',
        ];
    }

    public function serviceCase(): BelongsTo
    {
        return $this->belongsTo(ServiceCase::class, 'case_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(AttributionLine::class, 'set_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
