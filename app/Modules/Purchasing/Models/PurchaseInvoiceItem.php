<?php

namespace App\Modules\Purchasing\Models;

use App\Modules\Inventory\Models\Item;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $purchase_invoice_id
 * @property int $goods_receipt_item_id
 * @property int $item_id
 * @property string $qty
 * @property string $rate
 * @property string $amount
 * @property-read Item $item
 * @property-read GoodsReceiptItem $goodsReceiptItem
 */
class PurchaseInvoiceItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['goods_receipt_item_id', 'item_id', 'qty', 'rate', 'amount'];

    protected function casts(): array
    {
        return ['qty' => 'decimal:4', 'rate' => 'decimal:2', 'amount' => 'decimal:2'];
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /** @return BelongsTo<GoodsReceiptItem, $this> */
    public function goodsReceiptItem(): BelongsTo
    {
        return $this->belongsTo(GoodsReceiptItem::class);
    }
}
