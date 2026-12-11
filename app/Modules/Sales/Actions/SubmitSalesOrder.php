<?php

namespace App\Modules\Sales\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Models\User;
use App\Modules\Sales\Models\SalesOrder;

/**
 * Sales Order tidak menulis jurnal maupun stok. Finalisasi hanya mengunci pesanan.
 */
class SubmitSalesOrder
{
    public function __construct(private DocumentLifecycle $lifecycle) {}

    public function handle(SalesOrder $order, User $user): SalesOrder
    {
        return $this->lifecycle->submit($order, $user);
    }
}
