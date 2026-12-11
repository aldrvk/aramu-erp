<?php

namespace App\Modules\Purchasing\Models;

use App\Kernel\Document\Document;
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
