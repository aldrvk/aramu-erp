<?php

namespace App\Modules\Inventory\Models;

use App\Modules\Inventory\Enums\ItemType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property ItemType $item_type
 * @property int $uom_id
 * @property int $default_warehouse_id
 * @property string|null $product_line
 * @property int|null $shelf_life_months
 * @property string|null $selling_price
 * @property string $min_stock
 * @property bool $is_active
 * @property-read Uom $uom
 * @property-read Warehouse $defaultWarehouse
 */
class Item extends Model
{
    protected $fillable = [
        'code', 'name', 'item_type', 'uom_id', 'default_warehouse_id',
        'product_line', 'shelf_life_months', 'selling_price', 'min_stock', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'item_type' => ItemType::class,
            'selling_price' => 'decimal:2',
            'min_stock' => 'decimal:4',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Uom, $this> */
    public function uom(): BelongsTo
    {
        return $this->belongsTo(Uom::class);
    }

    /** @return BelongsTo<Warehouse, $this> */
    public function defaultWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'default_warehouse_id');
    }

    /** @return HasMany<Batch, $this> */
    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }
}
