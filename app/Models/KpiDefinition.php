<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KpiDefinition extends Model
{
    protected $fillable = ['role_id', 'category', 'weight', 'description'];

    protected function casts(): array
    {
        return ['weight' => 'decimal:2'];
    }
}
