<?php

namespace App\Modules\Manufacturing\Models;

use App\Modules\Inventory\Models\Item;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $production_entry_id
 * @property int $item_id
 * @property string $qty
 * @property string $cost
 * @property-read Item $item
 */
class ProductionEntryItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['item_id', 'qty', 'cost'];

    protected function casts(): array
    {
        return ['qty' => 'decimal:4', 'cost' => 'decimal:2'];
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
