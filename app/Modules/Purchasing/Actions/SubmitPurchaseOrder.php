<?php

namespace App\Modules\Purchasing\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Models\User;
use App\Modules\Purchasing\Models\PurchaseOrder;

/**
 * Purchase Order tidak menulis jurnal maupun stok. Finalisasi hanya mengunci pesanan.
 */
class SubmitPurchaseOrder
{
    public function __construct(private DocumentLifecycle $lifecycle) {}

    public function handle(PurchaseOrder $order, User $user): PurchaseOrder
    {
        return $this->lifecycle->submit($order, $user);
    }
}
