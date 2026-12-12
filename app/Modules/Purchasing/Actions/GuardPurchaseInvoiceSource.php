<?php

namespace App\Modules\Purchasing\Actions;

use App\Kernel\Document\InvalidDocumentAction;
use App\Kernel\Enums\DocStatus;
use App\Modules\Purchasing\Models\GoodsReceipt;
use App\Modules\Purchasing\Models\PurchaseInvoice;

/**
 * Dipanggil saat Tagihan Pemasok difinalkan. Penerimaan Barang sumber dikunci agar
 * dua Tagihan tidak bisa sama-sama terbit untuk satu Penerimaan Barang.
 */
class GuardPurchaseInvoiceSource
{
    public function handle(PurchaseInvoice $invoice): GoodsReceipt
    {
        $receipt = GoodsReceipt::lockForUpdate()->findOrFail($invoice->source_id);

        if ($receipt->status !== DocStatus::Submitted) {
            throw new InvalidDocumentAction("{$receipt->number} berstatus {$receipt->status->label()}. Tagihan hanya bisa memakai Penerimaan Barang final.");
        }
        if ($other = $receipt->activeInvoice($invoice->id)) {
            throw new InvalidDocumentAction("{$receipt->number} sudah punya Tagihan {$other->number}.");
        }

        return $receipt;
    }
}
