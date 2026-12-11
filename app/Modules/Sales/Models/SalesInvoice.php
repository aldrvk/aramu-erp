<?php

namespace App\Modules\Sales\Models;

use App\Kernel\Document\Document;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Selalu dibuat dari Surat Jalan final, satu Faktur aktif per Surat Jalan.
 * Harga mengikuti Sales Order. Subtotal, PPN, dan total disimpan saat dibuat dan dipakai jurnal apa adanya.
 *
 * @property int $customer_id
 * @property string $subtotal
 * @property string $tax
 * @property string $total
 * @property string|null $notes
 * @property-read Customer $customer
 * @property-read DeliveryNote $deliveryNote
 * @property-read SalesInvoice|null $amendedFrom
 * @property-read Collection<int, SalesInvoiceItem> $lines
 */
class SalesInvoice extends Document
{
    protected $fillable = ['customer_id', 'posting_date', 'notes', 'created_by'];

    protected function casts(): array
    {
        return parent::casts() + ['subtotal' => 'decimal:2', 'tax' => 'decimal:2', 'total' => 'decimal:2'];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<DeliveryNote, $this> */
    public function deliveryNote(): BelongsTo
    {
        return $this->belongsTo(DeliveryNote::class, 'source_id');
    }

    /** @return HasMany<SalesInvoiceItem, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(SalesInvoiceItem::class)->orderBy('id');
    }
}
