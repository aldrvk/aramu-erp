<?php

namespace App\Kernel\StockLedger;

use App\Kernel\AppendOnly;
use Illuminate\Database\Eloquent\Model;

class StockLedgerEntry extends Model
{
    use AppendOnly;

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'posting_date' => 'date',
            'qty' => 'decimal:4',
            'value' => 'decimal:2',
            'qty_after' => 'decimal:4',
            'is_reversal' => 'boolean',
        ];
    }
}
