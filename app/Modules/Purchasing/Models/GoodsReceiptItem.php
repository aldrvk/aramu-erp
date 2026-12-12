<?php

namespace App\Modules\Purchasing\Models;

use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Item;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $goods_receipt_id
 * @property int $purchase_order_item_id
 * @property int $item_id
 * @property int|null $batch_id
 * @property string $batch_code
 * @property Carbon|null $expiry_date
 * @property string $qty
 * @property-read Item $item
 * @property-read Batch|null $batch
 * @property-read PurchaseOrderItem $purchaseOrderItem
 */
class GoodsReceiptItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['purchase_order_item_id', 'item_id', 'batch_id', 'batch_code', 'expiry_date', 'qty'];

    protected function casts(): array
    {
        return [
            'expiry_date' => 'date',
            'qty' => 'decimal:4',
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

    /** @return BelongsTo<PurchaseOrderItem, $this> */
    public function purchaseOrderItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderItem::class);
    }
}
