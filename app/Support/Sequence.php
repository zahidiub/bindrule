<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class Sequence
{
    public static function next(string $key, string $prefix, int $width = 6): string
    {
        return DB::transaction(function () use ($key, $prefix, $width) {
            DB::table('sequences')->insertOrIgnore([
                'key' => $key,
                'current' => 0,
            ]);

            $current = (int) DB::table('sequences')->where('key', $key)->lockForUpdate()->value('current');
            $next = $current + 1;
            DB::table('sequences')->where('key', $key)->update(['current' => $next]);

            return sprintf('%s-%0'.$width.'d', $prefix, $next);
        });
    }
}
