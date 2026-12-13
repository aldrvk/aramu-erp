<?php

namespace App\Modules\Purchasing\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Kernel\GeneralLedger\GeneralLedger;
use App\Models\User;
use App\Modules\Purchasing\Models\PurchaseInvoice;

class CancelPurchaseInvoice
{
    public function __construct(
        private DocumentLifecycle $lifecycle,
        private GeneralLedger $ledger,
    ) {}

    public function handle(PurchaseInvoice $invoice, User $user): PurchaseInvoice
    {
        return $this->lifecycle->cancel($invoice, $user, function (PurchaseInvoice $invoice) {
            $this->ledger->reverse($invoice->voucher(today()));
        });
    }
}
