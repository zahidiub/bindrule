<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttributionLine extends Model
{
    protected $fillable = ['set_id', 'employee_id', 'percentage', 'credit_amount'];

    protected function casts(): array
    {
        return [
            'percentage' => 'decimal:2',
            'credit_amount' => 'decimal:2',
        ];
    }

    public function set(): BelongsTo
    {
        return $this->belongsTo(AttributionSet::class, 'set_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
