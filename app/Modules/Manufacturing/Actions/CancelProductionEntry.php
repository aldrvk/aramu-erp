<?php

namespace App\Modules\Manufacturing\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Kernel\GeneralLedger\GeneralLedger;
use App\Kernel\StockLedger\StockLedger;
use App\Models\User;
use App\Modules\Manufacturing\Models\ProductionEntry;

class CancelProductionEntry
{
    public function __construct(
        private DocumentLifecycle $lifecycle,
        private StockLedger $stock,
        private GeneralLedger $ledger,
    ) {}

    public function handle(ProductionEntry $entry, User $user): ProductionEntry
    {
        return $this->lifecycle->cancel($entry, $user, function (ProductionEntry $entry) {
            $voucher = $entry->voucher(today());
            $this->stock->reverse($voucher);

            if ($this->ledger->has($voucher)) {
                $this->ledger->reverse($voucher);
            }
        });
    }
}
