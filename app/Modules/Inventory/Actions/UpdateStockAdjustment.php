<?php

namespace App\Modules\Inventory\Actions;

use App\Kernel\Decimal;
use App\Kernel\Document\InvalidDocumentAction;
use App\Modules\Inventory\Models\StockAdjustment;
use Illuminate\Support\Facades\DB;

class UpdateStockAdjustment
{
    /** @param array{posting_date: string, reason?: string|null, lines: list<array{item_id: int|string, warehouse_id: int|string, batch_id: int|string, direction: string, qty: string|int, rate?: string|int|null}>} $data */
    public function handle(StockAdjustment $adjustment, array $data): StockAdjustment
    {
        if (! $adjustment->status->isEditable()) {
            throw new InvalidDocumentAction("{$adjustment->number} sudah {$adjustment->status->label()} dan tidak bisa diubah.");
        }

        return DB::transaction(function () use ($adjustment, $data) {
            $adjustment->fill([
                'posting_date' => $data['posting_date'],
                'reason' => $data['reason'] ?? null,
            ])->save();

            $adjustment->lines()->delete();
            $total = '0.00';

            foreach ($data['lines'] as $line) {
                $qty = bcadd((string) $line['qty'], '0', 4);
                $rate = bcadd((string) ($line['rate'] ?? '0'), '0', 2);
                $value = Decimal::round(bcmul($qty, $rate, 6), 2);
                $total = bcadd($total, $value, 2);

                $adjustment->lines()->create([
                    'item_id' => (int) $line['item_id'],
                    'warehouse_id' => (int) $line['warehouse_id'],
                    'batch_id' => (int) $line['batch_id'],
                    'direction' => $line['direction'],
                    'qty' => $qty,
                    'rate' => $rate,
                    'value' => $value,
                ]);
            }

            $adjustment->forceFill(['total_value' => $total])->save();

            return $adjustment;
        });
    }
}
