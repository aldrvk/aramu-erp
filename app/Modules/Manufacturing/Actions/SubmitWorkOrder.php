<?php

namespace App\Modules\Manufacturing\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Kernel\Document\InvalidDocumentAction;
use App\Kernel\Enums\DocStatus;
use App\Models\User;
use App\Modules\Manufacturing\Models\Bom;
use App\Modules\Manufacturing\Models\WorkOrder;

class SubmitWorkOrder
{
    public function __construct(private DocumentLifecycle $lifecycle) {}

    public function handle(WorkOrder $order, User $user): WorkOrder
    {
        return $this->lifecycle->submit($order, $user, function (WorkOrder $order) {
            $bom = Bom::lockForUpdate()->findOrFail($order->source_id);
            if ($bom->status !== DocStatus::Submitted) {
                throw new InvalidDocumentAction("BoM sumber {$bom->number} berstatus {$bom->status->label()}, sehingga Perintah Produksi tidak bisa difinalkan.");
            }
        });
    }
}
