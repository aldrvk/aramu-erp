<?php

namespace App\Modules\Purchasing\Models;

use App\Kernel\Document\Document;
use App\Kernel\Enums\DocStatus;
use App\Modules\Inventory\Models\Warehouse;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Selalu dibuat dari Purchase Order final (source_type purchase_order).
 *
 * @property int $supplier_id
 * @property string|null $notes
 * @property-read Supplier $supplier
 * @property-read PurchaseOrder $purchaseOrder
 * @property-read GoodsReceipt|null $amendedFrom
 * @property-read Collection<int, GoodsReceiptItem> $lines
 */
class GoodsReceipt extends Document
{
    protected $fillable = ['supplier_id', 'warehouse_id', 'posting_date', 'notes', 'created_by'];

    /** @return BelongsTo<Warehouse, $this> */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * Pasangan satu-satu: Tagihan Pemasok baru ditolak selama masih ada Tagihan yang tidak dibatalkan.
     */
    public function nextBlockedReason(): ?string
    {
        $invoice = $this->activeInvoice();

        return $invoice ? "{$this->number} sudah punya Tagihan {$invoice->number}. Batalkan Tagihan itu dulu kalau perlu membuat ulang." : null;
    }

    public function activeInvoice(?int $exceptId = null): ?PurchaseInvoice
    {
        return PurchaseInvoice::query()
            ->where('source_type', $this->documentType())
            ->where('source_id', $this->id)
            ->where('status', '!=', DocStatus::Cancelled)
            ->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))
            ->first();
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return BelongsTo<PurchaseOrder, $this> */
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'source_id');
    }

    /** @return HasMany<GoodsReceiptItem, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(GoodsReceiptItem::class)->orderBy('id');
    }
}
