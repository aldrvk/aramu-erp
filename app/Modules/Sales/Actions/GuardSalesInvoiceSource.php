<?php

namespace App\Modules\Sales\Actions;

use App\Kernel\Document\InvalidDocumentAction;
use App\Kernel\Enums\DocStatus;
use App\Modules\Sales\Models\DeliveryNote;
use App\Modules\Sales\Models\SalesInvoice;

/**
 * Surat Jalan sumber dikunci, harus final, dan belum punya Faktur aktif lain.
 */
class GuardSalesInvoiceSource
{
    public function handle(SalesInvoice $invoice): DeliveryNote
    {
        $note = DeliveryNote::lockForUpdate()->findOrFail($invoice->source_id);

        if ($note->status !== DocStatus::Submitted) {
            throw new InvalidDocumentAction("{$note->number} berstatus {$note->status->label()}. Faktur hanya bisa memakai Surat Jalan final.");
        }

        if ($other = $note->activeInvoice(exceptId: $invoice->id)) {
            throw new InvalidDocumentAction("{$note->number} sudah punya Faktur {$other->number}.");
        }

        return $note;
    }
}
