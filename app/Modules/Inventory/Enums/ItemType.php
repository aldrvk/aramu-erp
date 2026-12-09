<?php

namespace App\Modules\Inventory\Enums;

enum ItemType: string
{
    case RawMaterial = 'raw_material';
    case Packaging = 'packaging';
    case FinishedGood = 'finished_good';

    public function label(): string
    {
        return match ($this) {
            self::RawMaterial => 'Bahan baku',
            self::Packaging => 'Kemasan',
            self::FinishedGood => 'Barang jadi',
        };
    }
}
