<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

final class AuditLogger
{
    public static bool $enabled = true;

    /**
     * @var array<int, string>
     */
    private const SENSITIVE = [
        'password',
        'remember_token',
        'mfa_secret',
        'mfa_recovery_codes',
        'identifier',
        'phone',
        'cnic',
        'ntn',
        'emergency_contact',
        'notes',
        'body',
        'working_papers',
        'communication_preferences',
    ];

    public static function record(string $action, ?Model $model = null, ?string $summary = null, mixed $before = null, mixed $after = null): void
    {
        if (! self::$enabled) {
            return;
        }

        $request = request();

        AuditLog::query()->insert([
            'user_id' => Auth::id(),
            'action' => $action,
            'auditable_type' => $model ? $model::class : null,
            'auditable_id' => $model?->getKey(),
            'summary' => $summary ?? self::defaultSummary($action, $model),
            'before' => self::encode($before),
            'after' => self::encode($after),
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? substr((string) $request->userAgent(), 0, 255) : null,
            'created_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $values
     * @return array<string, mixed>|null
     */
    public static function scrub(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        foreach (array_keys($values) as $key) {
            if (in_array($key, self::SENSITIVE, true)) {
                unset($values[$key]);
            }
        }

        return $values;
    }

    private static function defaultSummary(string $action, ?Model $model): string
    {
        $name = $model ? class_basename($model) : 'record';

        return ucfirst($action).' '.$name.($model?->getKey() ? ' #'.$model->getKey() : '');
    }

    private static function encode(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_array($value)) {
            $value = self::scrub($value);
        }

        return json_encode($value, JSON_THROW_ON_ERROR);
    }
}
