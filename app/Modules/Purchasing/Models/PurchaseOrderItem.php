<?php

namespace App\Modules\Purchasing\Models;

use App\Modules\Inventory\Models\Item;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $item_id
 * @property string $qty
 * @property string $rate
 * @property string $amount
 * @property-read Item $item
 */
class PurchaseOrderItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['item_id', 'qty', 'rate', 'amount'];

    protected function casts(): array
    {
        return ['qty' => 'decimal:4', 'rate' => 'decimal:2', 'amount' => 'decimal:2'];
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
