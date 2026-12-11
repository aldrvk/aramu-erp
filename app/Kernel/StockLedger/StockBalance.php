<?php

namespace App\Kernel\StockLedger;

use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Item;
use App\Modules\Inventory\Models\Warehouse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cache saldo per bets dan gudang, diperbarui di transaksi yang sama dengan stock_ledger_entries.
 * Jumlah value semua bets satu item di satu gudang dibagi jumlah qty-nya adalah moving average.
 *
 * @property int $id
 * @property int $item_id
 * @property int $warehouse_id
 * @property int $batch_id
 * @property string $qty
 * @property string $value
 * @property-read Item $item
 * @property-read Warehouse $warehouse
 * @property-read Batch $batch
 */
class StockBalance extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['qty' => 'decimal:4', 'value' => 'decimal:2'];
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
