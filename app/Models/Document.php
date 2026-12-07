<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Document extends Model
{
    use RecordsAudit;

    protected $fillable = [
        'documentable_type', 'documentable_id', 'category', 'classification', 'disk', 'path',
        'original_name', 'mime', 'size', 'checksum', 'version', 'uploaded_by', 'retention_until',
    ];

    protected function casts(): array
    {
        return ['retention_until' => 'date'];
    }

    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
