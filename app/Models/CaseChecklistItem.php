<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaseChecklistItem extends Model
{
    use RecordsAudit;

    protected $fillable = ['case_id', 'label', 'required', 'status', 'sort', 'notes', 'updated_by'];

    protected function casts(): array
    {
        return ['required' => 'boolean'];
    }

    public function case(): BelongsTo
    {
        return $this->belongsTo(ServiceCase::class, 'case_id');
    }
}
