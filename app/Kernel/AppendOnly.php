<?php

namespace App\Kernel;

use LogicException;

/**
 * Baris ledger hanya boleh ditambah. Koreksi ditulis sebagai baris pembalik.
 */
trait AppendOnly
{
    protected static function bootAppendOnly(): void
    {
        static::updating(fn () => throw new LogicException('Baris ledger tidak boleh diubah.'));
        static::deleting(fn () => throw new LogicException('Baris ledger tidak boleh dihapus.'));
    }
}
