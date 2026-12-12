<?php

namespace App\Modules\Purchasing\Models;

use App\Kernel\Document\Document;
use App\Modules\Accounting\Models\Account;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu Pembayaran Pemasok melunasi satu Tagihan, boleh sebagian. Tidak ada tabel alokasi.
 *
 * @property int $supplier_id
 * @property int $account_id
 * @property string $amount
 * @property string|null $reference
 * @property string|null $notes
 * @property-read Supplier $supplier
 * @property-read Account $account
 * @property-read PurchaseInvoice $purchaseInvoice
 * @property-read SupplierPayment|null $amendedFrom
 */
class SupplierPayment extends Document
{
    /** Akun sumber pembayaran: Kas dan Bank. */
    public const PAYMENT_ACCOUNTS = ['1101', '1102'];

    protected $fillable = ['supplier_id', 'account_id', 'posting_date', 'amount', 'reference', 'notes', 'created_by'];

    protected function casts(): array
    {
        return parent::casts() + ['amount' => 'decimal:2'];
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return BelongsTo<Account, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** @return BelongsTo<PurchaseInvoice, $this> */
    public function purchaseInvoice(): BelongsTo
    {
        return $this->belongsTo(PurchaseInvoice::class, 'source_id');
    }
}
