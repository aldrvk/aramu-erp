<?php

namespace App\Modules\Manufacturing\Actions;

use App\Kernel\Document\InvalidDocumentAction;
use App\Modules\Manufacturing\Models\QualityCheck;

class UpdateQualityCheck
{
    /** @param array{posting_date: string, result: string, notes?: string|null} $data */
    public function handle(QualityCheck $qc, array $data): QualityCheck
    {
        if (! $qc->status->isEditable()) {
            throw new InvalidDocumentAction("{$qc->number} sudah {$qc->status->label()} dan tidak bisa diubah.");
        }

        $qc->fill([
            'posting_date' => $data['posting_date'],
            'result' => $data['result'],
            'notes' => $data['notes'] ?? null,
        ])->save();

        return $qc;
    }
}
