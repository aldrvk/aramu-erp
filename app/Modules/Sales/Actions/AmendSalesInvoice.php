<?php

namespace App\Modules\Sales\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Kernel\Document\InvalidDocumentAction;
use App\Models\User;
use App\Modules\Sales\Models\SalesInvoice;

class AmendSalesInvoice
{
    public function __construct(private DocumentLifecycle $lifecycle) {}

    public function handle(SalesInvoice $invoice, User $user): SalesInvoice
    {
        // Pasangan satu-satu: revisi tidak boleh menjadi Faktur aktif kedua untuk Surat Jalan yang sama.
        if ($reason = $invoice->deliveryNote->nextBlockedReason()) {
            throw new InvalidDocumentAction($reason);
        }

        return $this->lifecycle->amend($invoice, $user, function (SalesInvoice $draft, SalesInvoice $source) {
            foreach ($source->lines as $line) {
                $draft->lines()->create($line->only(['delivery_note_item_id', 'item_id', 'qty', 'rate', 'amount']));
            }
        });
    }
}
