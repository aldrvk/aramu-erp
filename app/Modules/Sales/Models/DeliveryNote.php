<?php

namespace App\Modules\Sales\Models;

use App\Kernel\Document\Document;
use App\Kernel\Enums\DocStatus;
use App\Modules\Inventory\Models\Warehouse;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Selalu dibuat dari Sales Order final (source_type sales_order).
 *
 * @property int $customer_id
 * @property string|null $notes
 * @property-read Customer $customer
 * @property-read SalesOrder $salesOrder
 * @property-read DeliveryNote|null $amendedFrom
 * @property-read Collection<int, DeliveryNoteItem> $lines
 */
class DeliveryNote extends Document
{
    protected $fillable = ['customer_id', 'warehouse_id', 'posting_date', 'notes', 'created_by'];

    /** @return BelongsTo<Warehouse, $this> */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * Pasangan satu-satu: Faktur baru ditolak selama masih ada Faktur yang tidak dibatalkan.
     */
    public function nextBlockedReason(): ?string
    {
        $invoice = $this->activeInvoice();

        return $invoice ? "{$this->number} sudah punya Faktur {$invoice->number}. Batalkan Faktur itu dulu kalau perlu membuat ulang." : null;
    }

    public function activeInvoice(?int $exceptId = null): ?SalesInvoice
    {
        return SalesInvoice::query()
            ->where('source_type', $this->documentType())
            ->where('source_id', $this->id)
            ->where('status', '!=', DocStatus::Cancelled)
            ->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))
            ->first();
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<SalesOrder, $this> */
    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class, 'source_id');
    }

    /** @return HasMany<DeliveryNoteItem, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(DeliveryNoteItem::class)->orderBy('id');
    }
}
