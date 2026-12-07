<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiscountPolicy extends Model
{
    protected $fillable = [
        'name', 'min_percent', 'max_percent', 'approver_role_id', 'auto_approve',
        'justification_required', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'min_percent' => 'decimal:2',
            'max_percent' => 'decimal:2',
            'auto_approve' => 'boolean',
            'justification_required' => 'boolean',
        ];
    }

    public function approverRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'approver_role_id');
    }

    /**
     * @return Collection<int, self>
     */
    public static function band(string $percent): Collection
    {
        return static::query()
            ->where('min_percent', '<=', $percent)
            ->where('max_percent', '>=', $percent)
            ->orderBy('sort')
            ->get();
    }
}
