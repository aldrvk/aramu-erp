<?php

namespace App\Kernel;

/**
 * Pembulatan half-up untuk string desimal. bcround baru ada di PHP 8.4, sedangkan proyek masih mengizinkan 8.3.
 */
final class Decimal
{
    /** 120.5000 menjadi 120.5, untuk pesan ke user. */
    public static function plain(string $value): string
    {
        return str_contains($value, '.') ? rtrim(rtrim($value, '0'), '.') : $value;
    }

    public static function round(string $value, int $scale): string
    {
        $half = '0.'.str_repeat('0', $scale).'5';

        return str_starts_with($value, '-')
            ? bcsub($value, $half, $scale)
            : bcadd($value, $half, $scale);
    }
}
