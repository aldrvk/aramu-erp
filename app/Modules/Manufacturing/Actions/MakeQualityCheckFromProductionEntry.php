<?php

namespace App\Modules\Manufacturing\Actions;

use App\Kernel\Document\InvalidDocumentAction;
use App\Kernel\Enums\DocStatus;
use App\Models\User;
use App\Modules\Manufacturing\Models\ProductionEntry;
use App\Modules\Manufacturing\Models\QualityCheck;
use Illuminate\Support\Facades\DB;

class MakeQualityCheckFromProductionEntry
{
    public function handle(ProductionEntry $entry, User $user): QualityCheck
    {
        return DB::transaction(function () use ($entry, $user) {
            $entry = ProductionEntry::lockForUpdate()->findOrFail($entry->id);

            if ($entry->status !== DocStatus::Submitted) {
                throw new InvalidDocumentAction("Pemeriksaan QC hanya bisa dibuat dari Hasil Produksi final, sedangkan {$entry->number} berstatus {$entry->status->label()}.");
            }
            if ($reason = $entry->nextBlockedReason()) {
                throw new InvalidDocumentAction($reason);
            }
            if (! $entry->batch_id) {
                throw new InvalidDocumentAction("{$entry->number} belum punya bets hasil produksi.");
            }

            $qc = new QualityCheck([
                'item_id' => $entry->item_id,
                'batch_id' => $entry->batch_id,
                'result' => QualityCheck::PASSED,
                'created_by' => $user->id,
            ]);
            $qc->source()->associate($entry);
            $qc->save();

            return $qc;
        });
    }
}
