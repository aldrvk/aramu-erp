<?php

namespace App\Modules\Manufacturing\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Kernel\Document\InvalidDocumentAction;
use App\Kernel\Enums\DocStatus;
use App\Kernel\GeneralLedger\GeneralLedger;
use App\Kernel\StockLedger\StockLedger;
use App\Models\User;
use App\Modules\Inventory\Enums\BatchStatus;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Manufacturing\Models\ProductionEntry;
use App\Modules\Manufacturing\Models\WorkOrder;

/**
 * Bahan keluar FEFO, barang jadi masuk sebagai bets baru berstatus karantina
 * senilai total biaya bahan terpakai. Jurnal: Dr 1302 Persediaan Barang Jadi, Cr 1301 Persediaan Bahan.
 */
class SubmitProductionEntry
{
    public function __construct(
        private DocumentLifecycle $lifecycle,
        private StockLedger $stock,
        private GeneralLedger $ledger,
    ) {}

    public function handle(ProductionEntry $entry, User $user): ProductionEntry
    {
        return $this->lifecycle->submit($entry, $user, function (ProductionEntry $entry) {
            $order = WorkOrder::lockForUpdate()->findOrFail($entry->source_id);
            if ($order->status !== DocStatus::Submitted) {
                throw new InvalidDocumentAction("{$order->number} berstatus {$order->status->label()}. Hasil Produksi hanya bisa memakai Perintah Produksi final.");
            }
            if ($other = $order->activeProductionEntry($entry->id)) {
                throw new InvalidDocumentAction("{$order->number} sudah punya Hasil Produksi {$other->number}.");
            }

            $voucher = $entry->voucher();
            $totalCost = '0.00';

            foreach ($entry->lines()->with('item.defaultWarehouse')->get() as $line) {
                $lineCost = '0.00';
                foreach ($this->stock->issueFefo($voucher, $line->item, $line->item->defaultWarehouse, $line->qty) as $pick) {
                    $lineCost = bcadd($lineCost, $pick['value'], 2);
                }
                $line->update(['cost' => $lineCost]);
                $totalCost = bcadd($totalCost, $lineCost, 2);
            }

            $finished = $entry->item()->with('defaultWarehouse')->firstOrFail();
            $months = $finished->shelf_life_months ?? 12;
            $batch = Batch::create([
                'code' => $entry->batch_code,
                'item_id' => $finished->id,
                'manufacture_date' => $entry->posting_date,
                'expiry_date' => $entry->posting_date->copy()->addMonths($months),
                'status' => BatchStatus::Quarantine,
            ]);

            $rate = bccomp($entry->qty, '0', 4) > 0 ? bcdiv($totalCost, $entry->qty, 6) : '0';
            $targetWarehouse = $entry->warehouse ?? $finished->defaultWarehouse;
            $this->stock->receive($voucher, $batch, $targetWarehouse, $entry->qty, $rate);

            $entry->forceFill(['batch_id' => $batch->id, 'total_cost' => $totalCost])->save();

            if (bccomp($totalCost, '0', 2) > 0) {
                $this->ledger->post($voucher, [['1302', $totalCost, 0], ['1301', 0, $totalCost]]);
            }
        });
    }
}
