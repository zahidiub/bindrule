<?php

namespace App\Support;

final class Money
{
    public static function of(string|int|float|null $amount): string
    {
        if ($amount === null || $amount === '') {
            return '0.00';
        }

        return bcadd((string) $amount, '0', 2);
    }

    public static function add(string|int|float|null $left, string|int|float|null $right): string
    {
        return bcadd(self::of($left), self::of($right), 2);
    }

    public static function sub(string|int|float|null $left, string|int|float|null $right): string
    {
        return bcsub(self::of($left), self::of($right), 2);
    }

    public static function percentOf(string|int|float|null $amount, string|int|float|null $percent): string
    {
        return bcdiv(bcmul(self::of($amount), self::of($percent), 4), '100', 2);
    }

    public static function cmp(string|int|float|null $left, string|int|float|null $right): int
    {
        return bccomp(self::of($left), self::of($right), 2);
    }

    public static function format(string|int|float|null $amount): string
    {
        $normalized = self::of($amount);
        $negative = str_starts_with($normalized, '-');
        $normalized = ltrim($normalized, '-');
        [$whole, $fraction] = array_pad(explode('.', $normalized, 2), 2, '00');
        $whole = preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $whole) ?: '0';

        return ($negative ? '-' : '').'PKR '.$whole.'.'.$fraction;
    }
}
