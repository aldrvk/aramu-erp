<?php

namespace App\Modules\Manufacturing\Models;

use App\Kernel\Document\Document;
use App\Kernel\Enums\DocStatus;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Item;
use App\Modules\Inventory\Models\Warehouse;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Selalu dibuat dari Perintah Produksi final (satu-satu).
 * Saat difinalkan: bahan keluar FEFO, barang jadi masuk sebagai bets baru berstatus karantina.
 *
 * @property int $item_id
 * @property int|null $batch_id
 * @property string $batch_code
 * @property string $qty
 * @property string $total_cost
 * @property string|null $notes
 * @property-read Item $item
 * @property-read Batch|null $batch
 * @property-read WorkOrder $workOrder
 * @property-read ProductionEntry|null $amendedFrom
 * @property-read Collection<int, ProductionEntryItem> $lines
 */
class ProductionEntry extends Document
{
    protected $fillable = ['item_id', 'warehouse_id', 'batch_id', 'batch_code', 'qty', 'posting_date', 'notes', 'created_by'];

    /** @return BelongsTo<Warehouse, $this> */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    protected function casts(): array
    {
        return parent::casts() + ['qty' => 'decimal:4', 'total_cost' => 'decimal:2'];
    }

    public function nextBlockedReason(): ?string
    {
        $qc = $this->activeQualityCheck();

        return $qc ? "{$this->number} sudah punya Pemeriksaan QC {$qc->number}. Batalkan dulu kalau perlu membuat ulang." : null;
    }

    public function activeQualityCheck(?int $exceptId = null): ?QualityCheck
    {
        return QualityCheck::query()
            ->where('source_type', $this->documentType())
            ->where('source_id', $this->id)
            ->where('status', '!=', DocStatus::Cancelled)
            ->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))
            ->first();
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

    /** @return BelongsTo<WorkOrder, $this> */
    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class, 'source_id');
    }

    /** @return HasMany<ProductionEntryItem, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(ProductionEntryItem::class)->orderBy('id');
    }
}
