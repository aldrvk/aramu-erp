<?php

namespace App\Modules\Purchasing\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Models\User;
use App\Modules\Purchasing\Models\PurchaseOrder;

class AmendPurchaseOrder
{
    public function __construct(private DocumentLifecycle $lifecycle) {}

    public function handle(PurchaseOrder $order, User $user): PurchaseOrder
    {
        return $this->lifecycle->amend($order, $user, function (PurchaseOrder $draft, PurchaseOrder $source) {
            foreach ($source->lines as $line) {
                $draft->lines()->create($line->only(['item_id', 'qty', 'rate', 'amount']));
            }
        });
    }
}
