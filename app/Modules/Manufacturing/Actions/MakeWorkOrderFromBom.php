<?php

namespace App\Modules\Manufacturing\Actions;

use App\Kernel\Document\InvalidDocumentAction;
use App\Kernel\Enums\DocStatus;
use App\Models\User;
use App\Modules\Manufacturing\Models\Bom;
use App\Modules\Manufacturing\Models\WorkOrder;
use Illuminate\Support\Facades\DB;

class MakeWorkOrderFromBom
{
    public function handle(Bom $bom, User $user): WorkOrder
    {
        return DB::transaction(function () use ($bom, $user) {
            $bom = Bom::lockForUpdate()->findOrFail($bom->id);

            if ($bom->status !== DocStatus::Submitted) {
                throw new InvalidDocumentAction("Perintah Produksi hanya bisa dibuat dari BoM final, sedangkan {$bom->number} berstatus {$bom->status->label()}.");
            }

            $order = new WorkOrder([
                'item_id' => $bom->item_id,
                'qty' => $bom->output_qty,
                'created_by' => $user->id,
            ]);
            $order->source()->associate($bom);
            $order->save();

            return $order;
        });
    }
}
