<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OffboardingItem extends Model
{
    protected $fillable = ['employee_id', 'label', 'completed', 'completed_by', 'completed_at'];

    protected function casts(): array
    {
        return [
            'completed' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }
}
