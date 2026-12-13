<?php

namespace App\Modules\Purchasing\Actions;

use App\Kernel\Document\InvalidDocumentAction;
use App\Modules\Purchasing\Models\PurchaseInvoice;

class UpdatePurchaseInvoice
{
    /** @param array{posting_date: string, notes?: string|null} $data */
    public function handle(PurchaseInvoice $invoice, array $data): PurchaseInvoice
    {
        if (! $invoice->status->isEditable()) {
            throw new InvalidDocumentAction("{$invoice->number} sudah {$invoice->status->label()} dan tidak bisa diubah.");
        }

        $invoice->fill(['posting_date' => $data['posting_date'], 'notes' => $data['notes'] ?? null])->save();

        return $invoice;
    }
}
