<?php

namespace App\Modules\Purchasing\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Models\User;
use App\Modules\Purchasing\Models\PurchaseInvoice;

class AmendPurchaseInvoice
{
    public function __construct(private DocumentLifecycle $lifecycle) {}

    public function handle(PurchaseInvoice $invoice, User $user): PurchaseInvoice
    {
        return $this->lifecycle->amend($invoice, $user, function (PurchaseInvoice $draft, PurchaseInvoice $source) {
            $draft->forceFill($source->only(['subtotal', 'tax', 'total']))->save();

            foreach ($source->lines as $line) {
                $draft->lines()->create($line->only(['goods_receipt_item_id', 'item_id', 'qty', 'rate', 'amount']));
            }
        });
    }
}
