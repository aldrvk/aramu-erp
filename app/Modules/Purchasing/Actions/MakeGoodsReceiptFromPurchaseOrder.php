<?php

namespace App\Modules\Purchasing\Actions;

use App\Kernel\Document\InvalidDocumentAction;
use App\Kernel\Enums\DocStatus;
use App\Models\User;
use App\Modules\Purchasing\Models\GoodsReceipt;
use App\Modules\Purchasing\Models\PurchaseOrder;
use Illuminate\Support\Facades\DB;

/**
 * Draf Penerimaan Barang berisi semua baris PO yang masih punya sisa, dengan qty sebesar sisanya.
 */
class MakeGoodsReceiptFromPurchaseOrder
{
    public function handle(PurchaseOrder $order, User $user): GoodsReceipt
    {
        return DB::transaction(function () use ($order, $user) {
            $order = PurchaseOrder::with('lines')->lockForUpdate()->findOrFail($order->id);

            if ($order->status !== DocStatus::Submitted) {
                throw new InvalidDocumentAction("Penerimaan Barang hanya bisa dibuat dari Purchase Order final, sedangkan {$order->number} berstatus {$order->status->label()}.");
            }
            if ($reason = $order->nextBlockedReason()) {
                throw new InvalidDocumentAction($reason);
            }

            $receipt = new GoodsReceipt(['supplier_id' => $order->supplier_id, 'created_by' => $user->id]);
            $receipt->source()->associate($order);
            $receipt->save();

            $seq = 1;
            foreach ($order->remainingQty() as $lineId => $qty) {
                if (bccomp($qty, '0', 4) > 0) {
                    $receipt->lines()->create([
                        'purchase_order_item_id' => $lineId,
                        'item_id' => $order->lines->firstOrFail('id', $lineId)->item_id,
                        'batch_code' => sprintf('%s-%02d', $receipt->number, $seq++),
                        'expiry_date' => null,
                        'qty' => $qty,
                    ]);
                }
            }

            return $receipt;
        });
    }
}
