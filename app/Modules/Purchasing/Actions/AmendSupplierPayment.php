<?php

namespace App\Modules\Purchasing\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Models\User;
use App\Modules\Purchasing\Models\SupplierPayment;

class AmendSupplierPayment
{
    public function __construct(private DocumentLifecycle $lifecycle) {}

    public function handle(SupplierPayment $payment, User $user): SupplierPayment
    {
        return $this->lifecycle->amend($payment, $user);
    }
}
