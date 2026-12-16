<?php

namespace App\Modules\Purchasing\Actions;

use App\Kernel\Decimal;
use App\Kernel\Document\DocumentLifecycle;
use App\Kernel\Document\InvalidDocumentAction;
use App\Kernel\GeneralLedger\GeneralLedger;
use App\Kernel\StockLedger\StockLedger;
use App\Models\User;
use App\Modules\Inventory\Enums\BatchStatus;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Purchasing\Models\GoodsReceipt;

/**
 * Barang masuk ke gudang bawaan item dengan harga PO (moving average diperbarui oleh StockLedger),
 * lalu jurnal Dr 1301 Persediaan Bahan, Cr 2102 Barang Diterima Belum Ditagih.
 */
class SubmitGoodsReceipt
{
    public function __construct(
        private DocumentLifecycle $lifecycle,
        private GuardGoodsReceiptQty $guard,
        private StockLedger $stock,
        private GeneralLedger $ledger,
    ) {}

    public function handle(GoodsReceipt $receipt, User $user): GoodsReceipt
    {
        return $this->lifecycle->submit($receipt, $user, function (GoodsReceipt $receipt) {
            $this->guard->handle($receipt);
            $voucher = $receipt->voucher();
            $total = '0';

            foreach ($receipt->lines()->with(['item.defaultWarehouse', 'purchaseOrderItem'])->get() as $line) {
                $batch = Batch::firstOrCreate(
                    ['code' => $line->batch_code],
                    [
                        'item_id' => $line->item_id,
                        'manufacture_date' => $receipt->posting_date,
                        'expiry_date' => $line->expiry_date,
                        'status' => BatchStatus::Available,
                    ],
                );

                if ($batch->item_id !== $line->item_id) {
                    throw new InvalidDocumentAction("Kode bets {$line->batch_code} sudah dipakai item lain.");
                }

                $line->update(['batch_id' => $batch->id]);

                $rate = $line->purchaseOrderItem->rate;
                $warehouse = $receipt->warehouse ?? $line->item->defaultWarehouse;
                $this->stock->receive($voucher, $batch, $warehouse, $line->qty, $rate);
                $total = bcadd($total, Decimal::round(bcmul($line->qty, $rate, 6), 2), 2);
            }

            if (bccomp($total, '0', 2) > 0) {
                $this->ledger->post($voucher, [['1301', $total, 0], ['2102', 0, $total]]);
            }
        });
    }
}
