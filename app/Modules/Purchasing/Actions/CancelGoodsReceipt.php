<?php

namespace App\Modules\Purchasing\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Kernel\GeneralLedger\GeneralLedger;
use App\Kernel\StockLedger\StockLedger;
use App\Models\User;
use App\Modules\Purchasing\Models\GoodsReceipt;

class CancelGoodsReceipt
{
    public function __construct(
        private DocumentLifecycle $lifecycle,
        private StockLedger $stock,
        private GeneralLedger $ledger,
    ) {}

    public function handle(GoodsReceipt $receipt, User $user): GoodsReceipt
    {
        return $this->lifecycle->cancel($receipt, $user, function (GoodsReceipt $receipt) {
            $voucher = $receipt->voucher(today());
            $this->stock->reverse($voucher);

            if ($this->ledger->has($voucher)) {
                $this->ledger->reverse($voucher);
            }
        });
    }
}
