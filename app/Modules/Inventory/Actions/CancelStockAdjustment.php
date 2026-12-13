<?php

namespace App\Modules\Inventory\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Kernel\GeneralLedger\GeneralLedger;
use App\Kernel\StockLedger\StockLedger;
use App\Models\User;
use App\Modules\Inventory\Models\StockAdjustment;

class CancelStockAdjustment
{
    public function __construct(
        private DocumentLifecycle $lifecycle,
        private StockLedger $stock,
        private GeneralLedger $ledger,
    ) {}

    public function handle(StockAdjustment $adjustment, User $user): StockAdjustment
    {
        return $this->lifecycle->cancel($adjustment, $user, function (StockAdjustment $adjustment) {
            $voucher = $adjustment->voucher(today());
            $this->stock->reverse($voucher);

            if ($this->ledger->has($voucher)) {
                $this->ledger->reverse($voucher);
            }
        });
    }
}
