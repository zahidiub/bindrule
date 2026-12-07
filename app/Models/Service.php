<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Service extends Model
{
    use RecordsAudit;

    protected $fillable = [
        'category_id', 'department_id', 'code', 'name', 'description', 'active',
        'requires_review', 'credit_enabled', 'turnaround_days',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'requires_review' => 'boolean',
            'credit_enabled' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id');
    }

    public function feeVersions(): HasMany
    {
        return $this->hasMany(ServiceFeeVersion::class);
    }

    public function currentFee(): HasOne
    {
        return $this->hasOne(ServiceFeeVersion::class)->where('is_current', true);
    }

    public function templates(): HasMany
    {
        return $this->hasMany(ChecklistTemplate::class);
    }
}
