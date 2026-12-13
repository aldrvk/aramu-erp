<?php

namespace App\Modules\Purchasing\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Kernel\GeneralLedger\GeneralLedger;
use App\Models\User;
use App\Modules\Purchasing\Models\SupplierPayment;

class CancelSupplierPayment
{
    public function __construct(
        private DocumentLifecycle $lifecycle,
        private GeneralLedger $ledger,
    ) {}

    public function handle(SupplierPayment $payment, User $user): SupplierPayment
    {
        return $this->lifecycle->cancel($payment, $user, function (SupplierPayment $payment) {
            $this->ledger->reverse($payment->voucher(today()));
        });
    }
}
