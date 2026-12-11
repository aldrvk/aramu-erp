<?php

namespace App\Modules\Sales\Models;

use App\Kernel\Document\Document;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $customer_id
 * @property string $subtotal
 * @property string|null $notes
 * @property-read Customer $customer
 * @property-read SalesOrder|null $amendedFrom
 * @property-read Collection<int, SalesOrderItem> $lines
 */
class SalesOrder extends Document
{
    protected $fillable = ['customer_id', 'posting_date', 'notes', 'created_by'];

    protected function casts(): array
    {
        return parent::casts() + ['subtotal' => 'decimal:2'];
    }

    public function writesLedger(): bool
    {
        return false;
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return HasMany<SalesOrderItem, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(SalesOrderItem::class)->orderBy('id');
    }
}
