<?php

namespace App\Support;

final class SensitiveValue
{
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $value) ?? '';

        return $digits !== '' ? $digits : null;
    }

    public static function hash(?string $value): ?string
    {
        $normalized = self::normalize($value);

        return $normalized === null ? null : hash('sha256', $normalized);
    }

    public static function mask(?string $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        $digits = self::normalize($value) ?? $value;
        $tail = substr($digits, -4);

        return '•••• '.$tail;
    }
}
