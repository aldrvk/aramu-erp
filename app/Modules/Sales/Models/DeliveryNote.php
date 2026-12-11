<?php

namespace App\Modules\Sales\Models;

use App\Kernel\Document\Document;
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
    protected $fillable = ['customer_id', 'posting_date', 'notes', 'created_by'];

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
