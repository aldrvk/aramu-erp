<?php

namespace App\Modules\Sales\Actions;

use App\Kernel\Document\InvalidDocumentAction;
use App\Kernel\Enums\DocStatus;
use App\Modules\Sales\Models\CustomerPayment;
use App\Modules\Sales\Models\SalesInvoice;

/**
 * Faktur sumber dikunci lebih dulu, jadi dua pembayaran yang disimpan bersamaan tidak bisa melebihi tagihan.
 */
class GuardCustomerPaymentAmount
{
    public function handle(CustomerPayment $payment): SalesInvoice
    {
        $invoice = SalesInvoice::lockForUpdate()->findOrFail($payment->source_id);

        if ($invoice->status !== DocStatus::Submitted) {
            throw new InvalidDocumentAction("{$invoice->number} berstatus {$invoice->status->label()}. Penerimaan Kas hanya bisa memakai Faktur final.");
        }

        $outstanding = $invoice->outstanding($payment->id);
        if (bccomp($payment->amount, $outstanding, 2) > 0) {
            throw new InvalidDocumentAction('Nilai pembayaran melebihi sisa tagihan '.$invoice->number.'. Sisa yang bisa diterima: Rp '.number_format((float) $outstanding, 0, ',', '.').'.');
        }

        return $invoice;
    }
}
