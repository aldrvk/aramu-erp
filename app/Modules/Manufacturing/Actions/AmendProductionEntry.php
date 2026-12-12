<?php

namespace App\Modules\Manufacturing\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Models\User;
use App\Modules\Manufacturing\Models\ProductionEntry;

class AmendProductionEntry
{
    public function __construct(private DocumentLifecycle $lifecycle) {}

    public function handle(ProductionEntry $entry, User $user): ProductionEntry
    {
        return $this->lifecycle->amend($entry, $user, function (ProductionEntry $draft, ProductionEntry $source) {
            $draft->forceFill(['batch_code' => "B-{$draft->number}", 'total_cost' => '0.00'])->save();

            foreach ($source->lines as $line) {
                $draft->lines()->create(['item_id' => $line->item_id, 'qty' => $line->qty, 'cost' => '0.00']);
            }
        });
    }
}
