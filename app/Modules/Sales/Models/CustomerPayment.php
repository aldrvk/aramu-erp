<?php

namespace App\Modules\Sales\Models;

use App\Kernel\Document\Document;
use App\Modules\Accounting\Models\Account;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu Penerimaan Kas melunasi satu Faktur, boleh sebagian. Tidak ada tabel alokasi.
 *
 * @property int $customer_id
 * @property int $account_id
 * @property string $amount
 * @property string|null $reference
 * @property string|null $notes
 * @property-read Customer $customer
 * @property-read Account $account
 * @property-read SalesInvoice $salesInvoice
 * @property-read CustomerPayment|null $amendedFrom
 */
class CustomerPayment extends Document
{
    /** Akun tempat uang diterima: Kas dan Bank. */
    public const RECEIPT_ACCOUNTS = ['1101', '1102'];

    protected $fillable = ['customer_id', 'account_id', 'posting_date', 'amount', 'reference', 'notes', 'created_by'];

    protected function casts(): array
    {
        return parent::casts() + ['amount' => 'decimal:2'];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<Account, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** @return BelongsTo<SalesInvoice, $this> */
    public function salesInvoice(): BelongsTo
    {
        return $this->belongsTo(SalesInvoice::class, 'source_id');
    }
}
