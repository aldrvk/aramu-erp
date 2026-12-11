<?php

namespace App\Modules\Sales\Models;

use App\Modules\Inventory\Models\Item;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $sales_order_item_id
 * @property int $item_id
 * @property string $qty
 * @property-read Item $item
 * @property-read SalesOrderItem $salesOrderItem
 */
class DeliveryNoteItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['sales_order_item_id', 'item_id', 'qty'];

    protected function casts(): array
    {
        return ['qty' => 'decimal:4'];
    }

    /** @return BelongsTo<SalesOrderItem, $this> */
    public function salesOrderItem(): BelongsTo
    {
        return $this->belongsTo(SalesOrderItem::class);
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
