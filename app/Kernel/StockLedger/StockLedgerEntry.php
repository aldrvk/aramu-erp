<?php

namespace App\Kernel\StockLedger;

use App\Kernel\AppendOnly;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Item;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $item_id
 * @property int $warehouse_id
 * @property int $batch_id
 * @property string $qty
 * @property string $value
 * @property string $qty_after
 * @property bool $is_reversal
 * @property-read Item $item
 * @property-read Batch $batch
 */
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

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /** @return BelongsTo<Batch, $this> */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }
}
