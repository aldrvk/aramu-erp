<?php

namespace App\Modules\Sales\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Kernel\GeneralLedger\GeneralLedger;
use App\Models\User;
use App\Modules\Sales\Models\SalesInvoice;

class CancelSalesInvoice
{
    public function __construct(private DocumentLifecycle $lifecycle, private GeneralLedger $ledger) {}

    public function handle(SalesInvoice $invoice, User $user): SalesInvoice
    {
        return $this->lifecycle->cancel($invoice, $user, fn (SalesInvoice $invoice) => $this->ledger->reverse($invoice->voucher(today())));
    }
}
