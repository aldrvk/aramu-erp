<?php

namespace App\Modules\Manufacturing\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Models\User;
use App\Modules\Inventory\Enums\BatchStatus;
use App\Modules\Manufacturing\Models\QualityCheck;

/**
 * Membatalkan Pemeriksaan QC mengembalikan status bets ke karantina.
 */
class CancelQualityCheck
{
    public function __construct(private DocumentLifecycle $lifecycle) {}

    public function handle(QualityCheck $qc, User $user): QualityCheck
    {
        return $this->lifecycle->cancel($qc, $user, function (QualityCheck $qc) {
            $qc->batch()->update(['status' => BatchStatus::Quarantine]);
        });
    }
}
