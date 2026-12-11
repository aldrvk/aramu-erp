<?php

namespace App\Modules\Sales\Actions;

use App\Kernel\Document\InvalidDocumentAction;
use App\Kernel\Enums\DocStatus;
use App\Kernel\Tax;
use App\Models\User;
use App\Modules\Sales\Models\DeliveryNote;
use App\Modules\Sales\Models\SalesInvoice;
use Illuminate\Support\Facades\DB;

/**
 * Qty dari Surat Jalan, harga dari Sales Order. PPN dihitung sekali di sini lewat Tax::ppn.
 */
class MakeSalesInvoiceFromDeliveryNote
{
    public function handle(DeliveryNote $note, User $user): SalesInvoice
    {
        return DB::transaction(function () use ($note, $user) {
            $note = DeliveryNote::with('lines.salesOrderItem')->lockForUpdate()->findOrFail($note->id);

            if ($note->status !== DocStatus::Submitted) {
                throw new InvalidDocumentAction("Faktur hanya bisa dibuat dari Surat Jalan final, sedangkan {$note->number} berstatus {$note->status->label()}.");
            }
            if ($reason = $note->nextBlockedReason()) {
                throw new InvalidDocumentAction($reason);
            }

            $invoice = new SalesInvoice(['customer_id' => $note->customer_id, 'created_by' => $user->id]);
            $invoice->source()->associate($note);
            $invoice->save();

            $subtotal = '0';
            foreach ($note->lines as $line) {
                $rate = $line->salesOrderItem->rate;
                $amount = bcmul($line->qty, $rate, 2);
                $subtotal = bcadd($subtotal, $amount, 2);

                $invoice->lines()->create([
                    'delivery_note_item_id' => $line->id,
                    'item_id' => $line->item_id,
                    'qty' => $line->qty,
                    'rate' => $rate,
                    'amount' => $amount,
                ]);
            }

            $tax = Tax::ppn($subtotal);
            $invoice->forceFill(['subtotal' => $subtotal, 'tax' => $tax, 'total' => bcadd($subtotal, $tax, 2)])->save();

            return $invoice;
        });
    }
}
