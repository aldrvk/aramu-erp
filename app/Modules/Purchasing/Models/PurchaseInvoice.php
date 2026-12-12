<?php

namespace App\Modules\Purchasing\Models;

use App\Kernel\Document\Document;
use App\Kernel\Enums\DocStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Selalu dibuat dari Penerimaan Barang final, satu Tagihan aktif per Penerimaan Barang.
 * Harga mengikuti Purchase Order. Subtotal, PPN Masukan, dan total disimpan saat dibuat dan dipakai jurnal apa adanya.
 *
 * @property int $supplier_id
 * @property string $subtotal
 * @property string $tax
 * @property string $total
 * @property string|null $notes
 * @property-read Supplier $supplier
 * @property-read GoodsReceipt $goodsReceipt
 * @property-read PurchaseInvoice|null $amendedFrom
 * @property-read Collection<int, PurchaseInvoiceItem> $lines
 */
class PurchaseInvoice extends Document
{
    protected $fillable = ['supplier_id', 'posting_date', 'notes', 'created_by'];

    protected function casts(): array
    {
        return parent::casts() + ['subtotal' => 'decimal:2', 'tax' => 'decimal:2', 'total' => 'decimal:2'];
    }

    /**
     * Pasangan bersisa menurut nilai: Pembayaran Pemasok baru ditolak kalau seluruh tagihan
     * sudah tercakup pembayaran final dan draf.
     */
    public function nextBlockedReason(): ?string
    {
        return bccomp($this->outstanding(), '0', 2) > 0
            ? null
            : "Seluruh tagihan {$this->number} sudah tercakup Pembayaran Pemasok draf atau final.";
    }

    /** Sisa tagihan = total dikurangi pembayaran final dan draf. */
    public function outstanding(?int $exceptPaymentId = null): string
    {
        return bcsub($this->total, $this->paid([DocStatus::Draft, DocStatus::Submitted], $exceptPaymentId), 2);
    }

    /** Dihitung dari pembayaran final saja (business-rules, status pelunasan). */
    public function paymentStatus(): string
    {
        $paid = $this->paid([DocStatus::Submitted]);

        return match (true) {
            bccomp($paid, '0', 2) === 0 => 'Belum dibayar',
            bccomp($paid, $this->total, 2) >= 0 => 'Lunas',
            default => 'Sebagian',
        };
    }

    /** @param list<DocStatus> $statuses */
    private function paid(array $statuses, ?int $exceptPaymentId = null): string
    {
        $sum = SupplierPayment::query()
            ->where('source_type', $this->documentType())
            ->where('source_id', $this->id)
            ->whereIn('status', array_map(fn (DocStatus $status) => $status->value, $statuses))
            ->when($exceptPaymentId, fn ($query) => $query->whereKeyNot($exceptPaymentId))
            ->sum('amount');

        return bcadd((string) $sum, '0', 2);
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return BelongsTo<GoodsReceipt, $this> */
    public function goodsReceipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class, 'source_id');
    }

    /** @return HasMany<PurchaseInvoiceItem, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(PurchaseInvoiceItem::class)->orderBy('id');
    }
}
