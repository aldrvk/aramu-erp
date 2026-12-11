<?php

namespace App\Modules\Sales\Models;

use App\Kernel\Document\Document;
use App\Kernel\Enums\DocStatus;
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

    public function nextBlockedReason(): ?string
    {
        $open = array_filter($this->remainingQty(), fn (string $qty) => bccomp($qty, '0', 4) > 0);

        return $open === [] ? "Semua qty {$this->number} sudah masuk Surat Jalan draf atau final." : null;
    }

    /**
     * Sisa per baris = qty SO dikurangi Surat Jalan draf dan final. Draf ikut dihitung
     * supaya dua Surat Jalan tidak bisa sama-sama mengirim sisa yang sama.
     *
     * @return array<int, string> sales_order_item_id => qty
     */
    public function remainingQty(?int $exceptNoteId = null): array
    {
        $delivered = $this->deliveredQty([DocStatus::Draft, DocStatus::Submitted], $exceptNoteId);

        return $this->lines->mapWithKeys(fn (SalesOrderItem $line) => [
            $line->id => bcsub($line->qty, $delivered[$line->id] ?? '0', 4),
        ])->all();
    }

    /** Hanya Surat Jalan final yang membuat pesanan Selesai. */
    public function deliveryStatus(): string
    {
        $shipped = $this->deliveredQty([DocStatus::Submitted]);
        $complete = $this->lines->every(fn (SalesOrderItem $line) => bccomp($shipped[$line->id] ?? '0', $line->qty, 4) >= 0);

        return match (true) {
            $shipped === [] => 'Belum dikirim',
            $complete => 'Selesai',
            default => 'Sebagian',
        };
    }

    /**
     * @param  list<DocStatus>  $statuses
     * @return array<int, string>
     */
    private function deliveredQty(array $statuses, ?int $exceptNoteId = null): array
    {
        return DeliveryNoteItem::query()
            ->join('delivery_notes', 'delivery_notes.id', '=', 'delivery_note_items.delivery_note_id')
            ->where('delivery_notes.source_type', $this->documentType())
            ->where('delivery_notes.source_id', $this->id)
            ->whereIn('delivery_notes.status', array_map(fn (DocStatus $status) => $status->value, $statuses))
            ->when($exceptNoteId, fn ($query) => $query->where('delivery_notes.id', '!=', $exceptNoteId))
            ->groupBy('delivery_note_items.sales_order_item_id')
            ->selectRaw('delivery_note_items.sales_order_item_id, SUM(delivery_note_items.qty) AS qty')
            ->pluck('qty', 'sales_order_item_id')
            ->map(fn ($qty) => (string) $qty)
            ->all();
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
