<?php

namespace App\Modules\Inventory\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Models\User;
use App\Modules\Inventory\Models\StockAdjustment;

class AmendStockAdjustment
{
    public function __construct(private DocumentLifecycle $lifecycle) {}

    public function handle(StockAdjustment $adjustment, User $user): StockAdjustment
    {
        return $this->lifecycle->amend($adjustment, $user, function (StockAdjustment $draft, StockAdjustment $source) {
            $draft->forceFill(['total_value' => '0.00'])->save();

            foreach ($source->lines as $line) {
                $draft->lines()->create($line->only(['item_id', 'warehouse_id', 'batch_id', 'direction', 'qty', 'rate', 'value']));
            }
        });
    }
}
