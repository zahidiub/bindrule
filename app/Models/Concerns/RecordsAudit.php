<?php

namespace App\Models\Concerns;

use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;

trait RecordsAudit
{
    public static function bootRecordsAudit(): void
    {
        static::created(function (Model $model): void {
            AuditLogger::record('created', $model, after: $model->getAttributes());
        });

        static::updated(function (Model $model): void {
            AuditLogger::record(
                'updated',
                $model,
                before: $model->getOriginal(),
                after: $model->getAttributes(),
            );
        });

        static::deleted(function (Model $model): void {
            AuditLogger::record('deleted', $model, before: $model->getOriginal());
        });
    }
}
