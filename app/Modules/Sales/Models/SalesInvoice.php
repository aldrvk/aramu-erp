<?php

namespace App\Modules\Sales\Models;

use App\Kernel\Document\Document;
use App\Kernel\Enums\DocStatus;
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

    /**
     * Pasangan bersisa menurut nilai: Penerimaan Kas baru ditolak kalau seluruh tagihan
     * sudah tercakup pembayaran final dan draf.
     */
    public function nextBlockedReason(): ?string
    {
        return bccomp($this->outstanding(), '0', 2) > 0
            ? null
            : "Seluruh tagihan {$this->number} sudah tercakup Penerimaan Kas draf atau final.";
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
        $sum = CustomerPayment::query()
            ->where('source_type', $this->documentType())
            ->where('source_id', $this->id)
            ->whereIn('status', array_map(fn (DocStatus $status) => $status->value, $statuses))
            ->when($exceptPaymentId, fn ($query) => $query->whereKeyNot($exceptPaymentId))
            ->sum('amount');

        return bcadd((string) $sum, '0', 2);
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
