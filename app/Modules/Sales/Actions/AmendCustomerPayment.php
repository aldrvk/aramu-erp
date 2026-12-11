<?php

namespace App\Modules\Sales\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Models\User;
use App\Modules\Sales\Models\CustomerPayment;

/**
 * Nilai revisi diperiksa lagi terhadap sisa tagihan saat disimpan dan difinalkan.
 */
class AmendCustomerPayment
{
    public function __construct(private DocumentLifecycle $lifecycle) {}

    public function handle(CustomerPayment $payment, User $user): CustomerPayment
    {
        return $this->lifecycle->amend($payment, $user);
    }
}
