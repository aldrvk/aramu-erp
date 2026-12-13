<?php

namespace App\Modules\Purchasing\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Models\User;
use App\Modules\Purchasing\Models\GoodsReceipt;

class AmendGoodsReceipt
{
    public function __construct(private DocumentLifecycle $lifecycle) {}

    public function handle(GoodsReceipt $receipt, User $user): GoodsReceipt
    {
        return $this->lifecycle->amend($receipt, $user, function (GoodsReceipt $draft, GoodsReceipt $source) {
            foreach ($source->lines as $line) {
                $draft->lines()->create([
                    'purchase_order_item_id' => $line->purchase_order_item_id,
                    'item_id' => $line->item_id,
                    'batch_code' => $line->batch_code,
                    'expiry_date' => $line->expiry_date,
                    'qty' => $line->qty,
                ]);
            }
        });
    }
}
