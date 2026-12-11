<?php

namespace App\Modules\Sales\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Models\User;
use App\Modules\Sales\Models\SalesOrder;

class AmendSalesOrder
{
    public function __construct(private DocumentLifecycle $lifecycle) {}

    public function handle(SalesOrder $order, User $user): SalesOrder
    {
        return $this->lifecycle->amend($order, $user, function (SalesOrder $draft, SalesOrder $source) {
            foreach ($source->lines as $line) {
                $draft->lines()->create($line->only(['item_id', 'qty', 'rate', 'amount']));
            }
        });
    }
}
