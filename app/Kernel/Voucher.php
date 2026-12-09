<?php

namespace App\Kernel;

/**
 * Identitas transaksi yang menulis ledger. Pembalikan memakai jenis dan nomor yang sama
 * dengan tanggal pembatalan.
 */
final readonly class Voucher
{
    public function __construct(
        public string $type,
        public string $number,
        public string $postingDate,
    ) {}
}
