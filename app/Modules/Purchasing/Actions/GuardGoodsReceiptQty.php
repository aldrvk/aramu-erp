<?php

namespace App\Modules\Purchasing\Actions;

use App\Kernel\Decimal;
use App\Kernel\Document\InvalidDocumentAction;
use App\Kernel\Enums\DocStatus;
use App\Modules\Purchasing\Models\GoodsReceipt;
use App\Modules\Purchasing\Models\PurchaseOrder;

/**
 * Dipanggil saat Penerimaan Barang disimpan dan difinalkan. PO sumber dikunci lebih dulu,
 * jadi dua Penerimaan Barang yang disimpan bersamaan tidak bisa melebihi qty pesanan.
 */
class GuardGoodsReceiptQty
{
    public function handle(GoodsReceipt $receipt): PurchaseOrder
    {
        $order = PurchaseOrder::with('lines')->lockForUpdate()->findOrFail($receipt->source_id);

        if ($order->status !== DocStatus::Submitted) {
            throw new InvalidDocumentAction("{$order->number} berstatus {$order->status->label()}. Penerimaan Barang hanya bisa memakai Purchase Order final.");
        }

        $remaining = $order->remainingQty($receipt->id);

        foreach ($receipt->lines()->with('item')->get() as $line) {
            $left = $remaining[$line->purchase_order_item_id] ?? '0';

            if (bccomp($line->qty, $left, 4) > 0) {
                throw new InvalidDocumentAction(
                    "Qty {$line->item->name} melebihi sisa {$order->number}. Sisa yang bisa diterima: ".Decimal::plain($left).'.'
                );
            }
        }

        return $order;
    }
}
