<?php

namespace App\Modules\Manufacturing\Models;

use App\Kernel\Document\Document;
use App\Modules\Inventory\Enums\ItemType;
use App\Modules\Inventory\Models\Item;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Resep produksi. Pasangan pakai ulang dengan Perintah Produksi: BoM final boleh dipakai
 * berulang tanpa sisa. Resep diubah dengan membuat BoM baru untuk produk yang sama.
 *
 * @property int $item_id
 * @property string $output_qty
 * @property string|null $notes
 * @property-read Item $item
 * @property-read Bom|null $amendedFrom
 * @property-read Collection<int, BomItem> $lines
 */
class Bom extends Document
{
    public const COMPONENT_TYPES = [ItemType::RawMaterial->value, ItemType::Packaging->value];

    protected $fillable = ['item_id', 'output_qty', 'posting_date', 'notes', 'created_by'];

    protected function casts(): array
    {
        return parent::casts() + ['output_qty' => 'decimal:4'];
    }

    public function writesLedger(): bool
    {
        return false;
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /** @return HasMany<BomItem, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(BomItem::class)->orderBy('id');
    }
}
