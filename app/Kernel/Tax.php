<?php

namespace App\Kernel;

final class Tax
{
    /**
     * PPN 12% x DPP nilai lain (11/12 harga jual), setara 11% dari DPP, dibulatkan ke rupiah.
     */
    public static function ppn(string|int $dpp): string
    {
        $exact = bcdiv(bcmul((string) $dpp, '132', 4), '1200', 4);

        return bcadd(Decimal::round($exact, 0), '0', 2);
    }
}
