<?php

namespace App\Modules\Manufacturing\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Models\User;
use App\Modules\Manufacturing\Models\WorkOrder;

class AmendWorkOrder
{
    public function __construct(private DocumentLifecycle $lifecycle) {}

    public function handle(WorkOrder $order, User $user): WorkOrder
    {
        return $this->lifecycle->amend($order, $user);
    }
}
