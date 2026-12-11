<?php

namespace App\Modules\Sales\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Kernel\GeneralLedger\GeneralLedger;
use App\Models\User;
use App\Modules\Sales\Models\CustomerPayment;

/**
 * Dr Kas atau Bank, Cr Piutang Usaha senilai pembayaran.
 */
class SubmitCustomerPayment
{
    public function __construct(
        private DocumentLifecycle $lifecycle,
        private GuardCustomerPaymentAmount $guard,
        private GeneralLedger $ledger,
    ) {}

    public function handle(CustomerPayment $payment, User $user): CustomerPayment
    {
        return $this->lifecycle->submit($payment, $user, function (CustomerPayment $payment) {
            $this->guard->handle($payment);
            $this->ledger->post($payment->voucher(), [
                [$payment->account->code, $payment->amount, 0],
                ['1201', 0, $payment->amount],
            ]);
        });
    }
}
