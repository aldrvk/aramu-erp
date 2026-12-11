<?php

namespace App\Modules\Sales\Actions;

use App\Kernel\Document\InvalidDocumentAction;
use App\Kernel\Enums\DocStatus;
use App\Models\User;
use App\Modules\Sales\Models\DeliveryNote;
use App\Modules\Sales\Models\SalesOrder;
use Illuminate\Support\Facades\DB;

/**
 * Draf Surat Jalan berisi semua baris SO yang masih punya sisa, dengan qty sebesar sisanya.
 */
class MakeDeliveryNoteFromSalesOrder
{
    public function handle(SalesOrder $order, User $user): DeliveryNote
    {
        return DB::transaction(function () use ($order, $user) {
            $order = SalesOrder::with('lines')->lockForUpdate()->findOrFail($order->id);

            if ($order->status !== DocStatus::Submitted) {
                throw new InvalidDocumentAction("Surat Jalan hanya bisa dibuat dari Sales Order final, sedangkan {$order->number} berstatus {$order->status->label()}.");
            }
            if ($reason = $order->nextBlockedReason()) {
                throw new InvalidDocumentAction($reason);
            }

            $note = new DeliveryNote(['customer_id' => $order->customer_id, 'created_by' => $user->id]);
            $note->source()->associate($order);
            $note->save();

            foreach ($order->remainingQty() as $lineId => $qty) {
                if (bccomp($qty, '0', 4) > 0) {
                    $note->lines()->create([
                        'sales_order_item_id' => $lineId,
                        'item_id' => $order->lines->firstOrFail('id', $lineId)->item_id,
                        'qty' => $qty,
                    ]);
                }
            }

            return $note;
        });
    }
}
