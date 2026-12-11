<?php

namespace App\Modules\Purchasing\Actions;

use App\Kernel\Document\InvalidDocumentAction;
use App\Modules\Purchasing\Models\PurchaseOrder;
use Illuminate\Support\Facades\DB;

class UpdatePurchaseOrder
{
    /**
     * @param  array{supplier_id: int|string, posting_date: string, notes?: string|null, lines: list<array{item_id: int|string, qty: string|int, rate: string|int}>}  $data
     */
    public function handle(PurchaseOrder $order, array $data): PurchaseOrder
    {
        if ($order->exists && ! $order->status->isEditable()) {
            throw new InvalidDocumentAction("{$order->number} sudah {$order->status->label()} dan tidak bisa diubah.");
        }

        return DB::transaction(function () use ($order, $data) {
            $order->fill([
                'supplier_id' => $data['supplier_id'],
                'posting_date' => $data['posting_date'],
                'notes' => $data['notes'] ?? null,
            ])->save();

            $order->lines()->delete();
            $subtotal = '0';

            foreach ($data['lines'] as $line) {
                $qty = bcadd((string) $line['qty'], '0', 4);
                $rate = bcadd((string) $line['rate'], '0', 2);
                $amount = bcmul($qty, $rate, 2);
                $subtotal = bcadd($subtotal, $amount, 2);

                $order->lines()->create(['item_id' => $line['item_id'], 'qty' => $qty, 'rate' => $rate, 'amount' => $amount]);
            }

            $order->forceFill(['subtotal' => $subtotal])->save();

            return $order;
        });
    }
}
