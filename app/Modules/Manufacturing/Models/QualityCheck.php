<?php

namespace App\Modules\Manufacturing\Models;

use App\Kernel\Document\Document;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Item;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pemeriksaan mutu satu bets hasil produksi.
 * Lolos -> tersedia, Gagal -> ditolak, Batal -> kembali ke karantina.
 *
 * @property int $item_id
 * @property int $batch_id
 * @property string $result
 * @property string|null $notes
 * @property-read Item $item
 * @property-read Batch $batch
 * @property-read ProductionEntry $productionEntry
 * @property-read QualityCheck|null $amendedFrom
 */
class QualityCheck extends Document
{
    public const PASSED = 'passed';

    public const FAILED = 'failed';

    protected $fillable = ['item_id', 'batch_id', 'result', 'posting_date', 'notes', 'created_by'];

    public function writesLedger(): bool
    {
        return false;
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

    /** @return BelongsTo<ProductionEntry, $this> */
    public function productionEntry(): BelongsTo
    {
        return $this->belongsTo(ProductionEntry::class, 'source_id');
    }
}
