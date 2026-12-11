<?php

namespace App\Modules\Sales\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Kernel\GeneralLedger\GeneralLedger;
use App\Models\User;
use App\Modules\Sales\Models\CustomerPayment;

class CancelCustomerPayment
{
    public function __construct(private DocumentLifecycle $lifecycle, private GeneralLedger $ledger) {}

    public function handle(CustomerPayment $payment, User $user): CustomerPayment
    {
        return $this->lifecycle->cancel($payment, $user, fn (CustomerPayment $payment) => $this->ledger->reverse($payment->voucher(today())));
    }
}
