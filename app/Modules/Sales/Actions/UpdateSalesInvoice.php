<?php

namespace App\Modules\Sales\Actions;

use App\Kernel\Document\InvalidDocumentAction;
use App\Modules\Sales\Models\SalesInvoice;

/**
 * Baris dan harga mengikuti dokumen sumber. Di draf hanya tanggal dan catatan yang bisa diubah.
 */
class UpdateSalesInvoice
{
    /** @param array{posting_date: string, notes?: string|null} $data */
    public function handle(SalesInvoice $invoice, array $data): SalesInvoice
    {
        if (! $invoice->status->isEditable()) {
            throw new InvalidDocumentAction("{$invoice->number} sudah {$invoice->status->label()} dan tidak bisa diubah.");
        }

        $invoice->update(['posting_date' => $data['posting_date'], 'notes' => $data['notes'] ?? null]);

        return $invoice;
    }
}
