<?php

namespace App\Modules\Purchasing\Actions;

use App\Kernel\Decimal;
use App\Kernel\Document\InvalidDocumentAction;
use App\Kernel\Enums\DocStatus;
use App\Kernel\Tax;
use App\Models\User;
use App\Modules\Purchasing\Models\GoodsReceipt;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use Illuminate\Support\Facades\DB;

/**
 * Qty dari Penerimaan Barang, harga dari Purchase Order. PPN Masukan dihitung sekali lewat Tax::ppn.
 */
class MakePurchaseInvoiceFromGoodsReceipt
{
    public function handle(GoodsReceipt $receipt, User $user): PurchaseInvoice
    {
        return DB::transaction(function () use ($receipt, $user) {
            $receipt = GoodsReceipt::with('lines.purchaseOrderItem')->lockForUpdate()->findOrFail($receipt->id);

            if ($receipt->status !== DocStatus::Submitted) {
                throw new InvalidDocumentAction("Tagihan hanya bisa dibuat dari Penerimaan Barang final, sedangkan {$receipt->number} berstatus {$receipt->status->label()}.");
            }
            if ($reason = $receipt->nextBlockedReason()) {
                throw new InvalidDocumentAction($reason);
            }

            $invoice = new PurchaseInvoice(['supplier_id' => $receipt->supplier_id, 'created_by' => $user->id]);
            $invoice->source()->associate($receipt);
            $invoice->save();

            $subtotal = '0';
            foreach ($receipt->lines as $line) {
                $rate = $line->purchaseOrderItem->rate;
                $amount = Decimal::round(bcmul($line->qty, $rate, 6), 2);
                $subtotal = bcadd($subtotal, $amount, 2);

                $invoice->lines()->create([
                    'goods_receipt_item_id' => $line->id,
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
