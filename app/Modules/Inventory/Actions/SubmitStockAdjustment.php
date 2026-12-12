<?php

namespace App\Modules\Inventory\Actions;

use App\Kernel\Decimal;
use App\Kernel\Document\DocumentLifecycle;
use App\Kernel\GeneralLedger\GeneralLedger;
use App\Kernel\StockLedger\StockBalance;
use App\Kernel\StockLedger\StockLedger;
use App\Models\User;
use App\Modules\Inventory\Enums\ItemType;
use App\Modules\Inventory\Models\StockAdjustment;

/**
 * Kurang (out): Dr 5201 Selisih Persediaan, Cr 1302/1301 (nilai moving average).
 * Lebih (in): Dr 1302/1301, Cr 5201 Selisih Persediaan.
 */
class SubmitStockAdjustment
{
    public function __construct(
        private DocumentLifecycle $lifecycle,
        private StockLedger $stock,
        private GeneralLedger $ledger,
    ) {}

    public function handle(StockAdjustment $adjustment, User $user): StockAdjustment
    {
        return $this->lifecycle->submit($adjustment, $user, function (StockAdjustment $adjustment) {
            $voucher = $adjustment->voucher();
            $glLines = [];
            $total = '0.00';

            foreach ($adjustment->lines()->with(['item', 'warehouse', 'batch'])->get() as $line) {
                $account = $line->item->item_type === ItemType::FinishedGood ? '1302' : '1301';

                if ($line->direction === 'out') {
                    $value = $this->stock->issue($voucher, $line->batch, $line->warehouse, $line->qty);
                    $rate = bccomp($line->qty, '0', 4) > 0 ? Decimal::round(bcdiv($value, $line->qty, 6), 2) : '0.00';
                    $line->update(['rate' => $rate, 'value' => $value]);

                    if (bccomp($value, '0', 2) > 0) {
                        $glLines[] = ['5201', $value, 0];
                        $glLines[] = [$account, 0, $value];
                    }
                } else {
                    $rate = $line->rate;
                    if (bccomp($rate, '0', 2) === 0) {
                        $sumQty = (string) StockBalance::where('item_id', $line->item_id)->where('warehouse_id', $line->warehouse_id)->sum('qty');
                        $sumVal = (string) StockBalance::where('item_id', $line->item_id)->where('warehouse_id', $line->warehouse_id)->sum('value');
                        if (bccomp($sumQty, '0', 4) > 0) {
                            $rate = Decimal::round(bcdiv($sumVal, $sumQty, 6), 2);
                        }
                    }

                    $this->stock->receive($voucher, $line->batch, $line->warehouse, $line->qty, $rate);
                    $value = Decimal::round(bcmul($line->qty, $rate, 6), 2);
                    $line->update(['rate' => $rate, 'value' => $value]);

                    if (bccomp($value, '0', 2) > 0) {
                        $glLines[] = [$account, $value, 0];
                        $glLines[] = ['5201', 0, $value];
                    }
                }

                $total = bcadd($total, $value, 2);
            }

            $adjustment->forceFill(['total_value' => $total])->save();

            if ($glLines !== []) {
                $this->ledger->post($voucher, $glLines);
            }
        });
    }
}
