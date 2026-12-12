<?php

namespace App\Modules\Purchasing\Actions;

use App\Kernel\Document\InvalidDocumentAction;
use App\Kernel\Enums\DocStatus;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Purchasing\Models\SupplierPayment;

/**
 * Dipanggil saat Pembayaran Pemasok disimpan dan difinalkan. Tagihan sumber dikunci agar
 * dua Pembayaran yang disimpan bersamaan tidak bisa melebihi sisa tagihan.
 */
class GuardSupplierPaymentAmount
{
    public function handle(SupplierPayment $payment): PurchaseInvoice
    {
        $invoice = PurchaseInvoice::lockForUpdate()->findOrFail($payment->source_id);

        if ($invoice->status !== DocStatus::Submitted) {
            throw new InvalidDocumentAction("{$invoice->number} berstatus {$invoice->status->label()}. Pembayaran Pemasok hanya bisa memakai Tagihan final.");
        }

        $outstanding = $invoice->outstanding($payment->id);
        if (bccomp($payment->amount, $outstanding, 2) > 0) {
            throw new InvalidDocumentAction(
                "Nilai pembayaran melebihi sisa {$invoice->number}. Sisa yang bisa dibayar: Rp ".number_format((float) $outstanding, 2, ',', '.').'.'
            );
        }

        return $invoice;
    }
}
