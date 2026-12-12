<?php

namespace App\Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $stock_adjustment_id
 * @property int $item_id
 * @property int $warehouse_id
 * @property int $batch_id
 * @property string $direction
 * @property string $qty
 * @property string $rate
 * @property string $value
 * @property-read Item $item
 * @property-read Warehouse $warehouse
 * @property-read Batch $batch
 */
class StockAdjustmentItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['item_id', 'warehouse_id', 'batch_id', 'direction', 'qty', 'rate', 'value'];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:4',
            'rate' => 'decimal:2',
            'value' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /** @return BelongsTo<Warehouse, $this> */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /** @return BelongsTo<Batch, $this> */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }
}
