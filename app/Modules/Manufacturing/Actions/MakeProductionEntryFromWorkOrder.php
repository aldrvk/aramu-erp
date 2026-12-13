<?php

namespace App\Modules\Manufacturing\Actions;

use App\Kernel\Document\InvalidDocumentAction;
use App\Kernel\Enums\DocStatus;
use App\Models\User;
use App\Modules\Manufacturing\Models\ProductionEntry;
use App\Modules\Manufacturing\Models\WorkOrder;
use Illuminate\Support\Facades\DB;

class MakeProductionEntryFromWorkOrder
{
    public function handle(WorkOrder $order, User $user): ProductionEntry
    {
        return DB::transaction(function () use ($order, $user) {
            $order = WorkOrder::lockForUpdate()->findOrFail($order->id);

            if ($order->status !== DocStatus::Submitted) {
                throw new InvalidDocumentAction("Hasil Produksi hanya bisa dibuat dari Perintah Produksi final, sedangkan {$order->number} berstatus {$order->status->label()}.");
            }
            if ($reason = $order->nextBlockedReason()) {
                throw new InvalidDocumentAction($reason);
            }

            $entry = new ProductionEntry([
                'item_id' => $order->item_id,
                'batch_code' => '',
                'qty' => $order->qty,
                'created_by' => $user->id,
            ]);
            $entry->source()->associate($order);
            $entry->save();
            $entry->forceFill(['batch_code' => "B-{$entry->number}"])->save();

            foreach ($order->requiredMaterials() as $mat) {
                $entry->lines()->create([
                    'item_id' => $mat['item_id'],
                    'qty' => $mat['qty'],
                    'cost' => '0.00',
                ]);
            }

            return $entry;
        });
    }
}
