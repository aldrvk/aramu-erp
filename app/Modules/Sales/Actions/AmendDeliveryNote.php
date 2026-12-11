<?php

namespace App\Modules\Sales\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Models\User;
use App\Modules\Sales\Models\DeliveryNote;

class AmendDeliveryNote
{
    public function __construct(private DocumentLifecycle $lifecycle) {}

    public function handle(DeliveryNote $note, User $user): DeliveryNote
    {
        return $this->lifecycle->amend($note, $user, function (DeliveryNote $draft, DeliveryNote $source) {
            foreach ($source->lines as $line) {
                $draft->lines()->create($line->only(['sales_order_item_id', 'item_id', 'qty']));
            }
        });
    }
}
