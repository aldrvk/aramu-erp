<?php

namespace App\Modules\Sales\Actions;

use App\Kernel\Decimal;
use App\Kernel\Document\InvalidDocumentAction;
use App\Kernel\Enums\DocStatus;
use App\Modules\Sales\Models\DeliveryNote;
use App\Modules\Sales\Models\SalesOrder;

/**
 * Dipanggil saat Surat Jalan disimpan dan difinalkan. SO sumber dikunci lebih dulu,
 * jadi dua Surat Jalan yang disimpan bersamaan tidak bisa melebihi qty pesanan.
 */
class GuardDeliveryNoteQty
{
    public function handle(DeliveryNote $note): SalesOrder
    {
        $order = SalesOrder::with('lines')->lockForUpdate()->findOrFail($note->source_id);

        if ($order->status !== DocStatus::Submitted) {
            throw new InvalidDocumentAction("{$order->number} berstatus {$order->status->label()}. Surat Jalan hanya bisa memakai Sales Order final.");
        }

        $remaining = $order->remainingQty($note->id);

        foreach ($note->lines()->with('item')->get() as $line) {
            $left = $remaining[$line->sales_order_item_id] ?? '0';

            if (bccomp($line->qty, $left, 4) > 0) {
                throw new InvalidDocumentAction(
                    "Qty {$line->item->name} melebihi sisa {$order->number}. Sisa yang bisa dikirim: ".Decimal::plain($left).'.'
                );
            }
        }

        return $order;
    }
}
