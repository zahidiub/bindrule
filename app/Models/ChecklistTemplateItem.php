<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChecklistTemplateItem extends Model
{
    protected $fillable = ['template_id', 'label', 'required', 'sort'];

    protected function casts(): array
    {
        return ['required' => 'boolean'];
    }
}
