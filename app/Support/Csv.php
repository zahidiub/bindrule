<?php

namespace App\Support;

final class Csv
{
    public static function safe(mixed $value): string
    {
        $string = (string) ($value ?? '');
        if ($string !== '' && in_array($string[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$string;
        }

        return $string;
    }
}
