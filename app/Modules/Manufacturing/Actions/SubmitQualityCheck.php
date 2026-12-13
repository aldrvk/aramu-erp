<?php

namespace App\Modules\Manufacturing\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Kernel\Document\InvalidDocumentAction;
use App\Kernel\Enums\DocStatus;
use App\Models\User;
use App\Modules\Inventory\Enums\BatchStatus;
use App\Modules\Manufacturing\Models\ProductionEntry;
use App\Modules\Manufacturing\Models\QualityCheck;

/**
 * Lolos melepas bets dari karantina menjadi tersedia. Gagal menandai bets sebagai ditolak.
 */
class SubmitQualityCheck
{
    public function __construct(private DocumentLifecycle $lifecycle) {}

    public function handle(QualityCheck $qc, User $user): QualityCheck
    {
        return $this->lifecycle->submit($qc, $user, function (QualityCheck $qc) {
            $entry = ProductionEntry::lockForUpdate()->findOrFail($qc->source_id);
            if ($entry->status !== DocStatus::Submitted) {
                throw new InvalidDocumentAction("{$entry->number} berstatus {$entry->status->label()}. Pemeriksaan QC hanya bisa memakai Hasil Produksi final.");
            }
            if ($other = $entry->activeQualityCheck($qc->id)) {
                throw new InvalidDocumentAction("{$entry->number} sudah punya Pemeriksaan QC {$other->number}.");
            }

            $status = $qc->result === QualityCheck::PASSED ? BatchStatus::Available : BatchStatus::Rejected;
            $qc->batch()->update(['status' => $status]);
        });
    }
}
