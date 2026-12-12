<?php

namespace App\Modules\Purchasing\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Kernel\GeneralLedger\GeneralLedger;
use App\Models\User;
use App\Modules\Purchasing\Models\SupplierPayment;

/**
 * Dr Hutang Usaha (2101), Cr Kas atau Bank senilai pembayaran.
 */
class SubmitSupplierPayment
{
    public function __construct(
        private DocumentLifecycle $lifecycle,
        private GuardSupplierPaymentAmount $guard,
        private GeneralLedger $ledger,
    ) {}

    public function handle(SupplierPayment $payment, User $user): SupplierPayment
    {
        return $this->lifecycle->submit($payment, $user, function (SupplierPayment $payment) {
            $this->guard->handle($payment);
            $this->ledger->post($payment->voucher(), [
                ['2101', $payment->amount, 0],
                [$payment->account->code, 0, $payment->amount],
            ]);
        });
    }
}
