<?php

namespace App\Modules\Sales\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Models\User;
use App\Modules\Sales\Models\SalesOrder;

class CancelSalesOrder
{
    public function __construct(private DocumentLifecycle $lifecycle) {}

    public function handle(SalesOrder $order, User $user): SalesOrder
    {
        return $this->lifecycle->cancel($order, $user);
    }
}
