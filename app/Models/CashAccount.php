<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashAccount extends Model
{
    protected $fillable = ['name', 'type', 'opening_balance', 'active'];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'active' => 'boolean',
        ];
    }

    public function entries(): HasMany
    {
        return $this->hasMany(CashbookEntry::class);
    }
}
