<?php

namespace App\Kernel;

/**
 * Pembulatan half-up untuk string desimal. bcround baru ada di PHP 8.4, sedangkan proyek masih mengizinkan 8.3.
 */
final class Decimal
{
    public static function round(string $value, int $scale): string
    {
        $half = '0.'.str_repeat('0', $scale).'5';

        return str_starts_with($value, '-')
            ? bcsub($value, $half, $scale)
            : bcadd($value, $half, $scale);
    }
}
