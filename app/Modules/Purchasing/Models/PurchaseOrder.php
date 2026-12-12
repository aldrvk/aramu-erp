<?php

namespace App\Modules\Purchasing\Models;

use App\Kernel\Document\Document;
use App\Kernel\Enums\DocStatus;
use App\Modules\Inventory\Enums\ItemType;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $supplier_id
 * @property string $subtotal
 * @property string|null $notes
 * @property-read Supplier $supplier
 * @property-read PurchaseOrder|null $amendedFrom
 * @property-read Collection<int, PurchaseOrderItem> $lines
 */
class PurchaseOrder extends Document
{
    /** Barang jadi diproduksi sendiri, tidak dibeli. */
    public const PURCHASABLE = [ItemType::RawMaterial->value, ItemType::Packaging->value];

    protected $fillable = ['supplier_id', 'posting_date', 'notes', 'created_by'];

    protected function casts(): array
    {
        return parent::casts() + ['subtotal' => 'decimal:2'];
    }

    public function writesLedger(): bool
    {
        return false;
    }

    public function nextBlockedReason(): ?string
    {
        $open = array_filter($this->remainingQty(), fn (string $qty) => bccomp($qty, '0', 4) > 0);

        return $open === [] ? "Semua qty {$this->number} sudah masuk Penerimaan Barang draf atau final." : null;
    }

    /**
     * Sisa per baris = qty PO dikurangi Penerimaan Barang draf dan final. Draf ikut dihitung
     * supaya dua Penerimaan Barang tidak bisa sama-sama menerima sisa yang sama.
     *
     * @return array<int, string> purchase_order_item_id => qty
     */
    public function remainingQty(?int $exceptReceiptId = null): array
    {
        $received = $this->receivedQty([DocStatus::Draft, DocStatus::Submitted], $exceptReceiptId);

        return $this->lines->mapWithKeys(fn (PurchaseOrderItem $line) => [
            $line->id => bcsub($line->qty, $received[$line->id] ?? '0', 4),
        ])->all();
    }

    /** Hanya Penerimaan Barang final yang membuat PO Selesai. */
    public function receiptStatus(): string
    {
        $received = $this->receivedQty([DocStatus::Submitted]);
        $complete = $this->lines->every(fn (PurchaseOrderItem $line) => bccomp($received[$line->id] ?? '0', $line->qty, 4) >= 0);

        return match (true) {
            $received === [] => 'Belum diterima',
            $complete => 'Selesai',
            default => 'Sebagian',
        };
    }

    /**
     * @param  list<DocStatus>  $statuses
     * @return array<int, string>
     */
    private function receivedQty(array $statuses, ?int $exceptReceiptId = null): array
    {
        return GoodsReceiptItem::query()
            ->join('goods_receipts', 'goods_receipts.id', '=', 'goods_receipt_items.goods_receipt_id')
            ->where('goods_receipts.source_type', $this->documentType())
            ->where('goods_receipts.source_id', $this->id)
            ->whereIn('goods_receipts.status', array_map(fn (DocStatus $status) => $status->value, $statuses))
            ->when($exceptReceiptId, fn ($query) => $query->where('goods_receipts.id', '!=', $exceptReceiptId))
            ->groupBy('goods_receipt_items.purchase_order_item_id')
            ->selectRaw('goods_receipt_items.purchase_order_item_id, SUM(goods_receipt_items.qty) AS qty')
            ->pluck('qty', 'purchase_order_item_id')
            ->map(fn ($qty) => (string) $qty)
            ->all();
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return HasMany<PurchaseOrderItem, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class)->orderBy('id');
    }
}
