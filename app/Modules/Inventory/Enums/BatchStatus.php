<?php

namespace App\Modules\Inventory\Enums;

/**
 * Karantina dan ditolak tetap terhitung di stok, tetapi dilewati FEFO dan tidak bisa dikirim.
 */
enum BatchStatus: string
{
    case Available = 'available';
    case Quarantine = 'quarantine';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Tersedia',
            self::Quarantine => 'Karantina',
            self::Rejected => 'Ditolak',
        };
    }
}
