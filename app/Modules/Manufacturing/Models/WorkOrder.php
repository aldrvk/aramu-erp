<?php

namespace App\Modules\Manufacturing\Models;

use App\Kernel\Document\Document;
use App\Kernel\Enums\DocStatus;
use App\Modules\Inventory\Models\Item;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Selalu dibuat dari BoM final. Pasangan pakai ulang dengan BoM, satu-satu dengan Hasil Produksi.
 *
 * @property int $item_id
 * @property string $qty
 * @property string|null $notes
 * @property-read Item $item
 * @property-read Bom $bom
 * @property-read WorkOrder|null $amendedFrom
 */
class WorkOrder extends Document
{
    protected $fillable = ['item_id', 'qty', 'posting_date', 'notes', 'created_by'];

    protected function casts(): array
    {
        return parent::casts() + ['qty' => 'decimal:4'];
    }

    public function writesLedger(): bool
    {
        return false;
    }

    public function submitBlockedReason(): ?string
    {
        $bom = $this->bom;
        if ($bom->status !== DocStatus::Submitted) {
            return "BoM sumber {$bom->number} berstatus {$bom->status->label()}, sehingga Perintah Produksi tidak bisa difinalkan.";
        }

        return null;
    }

    public function nextBlockedReason(): ?string
    {
        $entry = $this->activeProductionEntry();

        return $entry ? "{$this->number} sudah punya Hasil Produksi {$entry->number}. Batalkan dulu kalau perlu membuat ulang." : null;
    }

    public function activeProductionEntry(?int $exceptId = null): ?ProductionEntry
    {
        return ProductionEntry::query()
            ->where('source_type', $this->documentType())
            ->where('source_id', $this->id)
            ->where('status', '!=', DocStatus::Cancelled)
            ->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))
            ->first();
    }

    /**
     * Kebutuhan bahan = (qty / output_qty BoM) * qty komponen BoM.
     *
     * @return list<array{item_id: int, item: Item, qty: string}>
     */
    public function requiredMaterials(): array
    {
        $bom = $this->bom()->with('lines.item.uom')->firstOrFail();
        $ratio = bcdiv($this->qty, $bom->output_qty, 8);

        return $bom->lines->map(fn (BomItem $line) => [
            'item_id' => $line->item_id,
            'item' => $line->item,
            'qty' => bcadd(bcmul($line->qty, $ratio, 4), '0', 4),
        ])->all();
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /** @return BelongsTo<Bom, $this> */
    public function bom(): BelongsTo
    {
        return $this->belongsTo(Bom::class, 'source_id');
    }
}
