<?php

namespace App\Modules\Manufacturing\Actions;

use App\Kernel\Document\InvalidDocumentAction;
use App\Modules\Manufacturing\Models\ProductionEntry;

class UpdateProductionEntry
{
    /** @param array{posting_date: string, batch_code: string, notes?: string|null} $data */
    public function handle(ProductionEntry $entry, array $data): ProductionEntry
    {
        if (! $entry->status->isEditable()) {
            throw new InvalidDocumentAction("{$entry->number} sudah {$entry->status->label()} dan tidak bisa diubah.");
        }

        $entry->fill([
            'posting_date' => $data['posting_date'],
            'batch_code' => trim($data['batch_code']),
            'notes' => $data['notes'] ?? null,
        ])->save();

        return $entry;
    }
}
