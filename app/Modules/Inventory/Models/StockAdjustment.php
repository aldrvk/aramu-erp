<?php

namespace App\Modules\Inventory\Models;

use App\Kernel\Document\Document;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Koreksi stok (berdiri sendiri). Dibuat Gudang, difinalkan Manajer.
 *
 * @property string|null $reason
 * @property string $total_value
 * @property-read StockAdjustment|null $amendedFrom
 * @property-read Collection<int, StockAdjustmentItem> $lines
 */
class StockAdjustment extends Document
{
    protected $fillable = ['posting_date', 'reason', 'created_by'];

    protected function casts(): array
    {
        return parent::casts() + ['total_value' => 'decimal:2'];
    }

    /** @return HasMany<StockAdjustmentItem, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(StockAdjustmentItem::class)->orderBy('id');
    }
}
