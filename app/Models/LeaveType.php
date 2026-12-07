<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveType extends Model
{
    protected $fillable = ['name', 'code', 'annual_quota', 'paid'];

    protected function casts(): array
    {
        return [
            'annual_quota' => 'decimal:1',
            'paid' => 'boolean',
        ];
    }
}
