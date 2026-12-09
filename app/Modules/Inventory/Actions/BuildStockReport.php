<?php

namespace App\Modules\Inventory\Actions;

use App\Kernel\StockLedger\StockBalance;
use App\Modules\Inventory\Enums\BatchStatus;
use App\Modules\Inventory\Enums\ItemType;

/**
 * Saldo per bets dari stock_balances untuk halaman Stok & Bets.
 */
class BuildStockReport
{
    private const EXPIRING_DAYS = 60;

    /** @return array{tiles: list<array<string, mixed>>, batches: list<array<string, mixed>>} */
    public function handle(): array
    {
        $balances = StockBalance::with(['item.uom', 'warehouse', 'batch'])
            ->where('qty', '>', 0)
            ->get()
            ->sortBy([
                fn (StockBalance $a, StockBalance $b) => $a->item->code <=> $b->item->code,
                fn (StockBalance $a, StockBalance $b) => ($a->batch->expiry_date === null) <=> ($b->batch->expiry_date === null),
                fn (StockBalance $a, StockBalance $b) => $a->batch->expiry_date <=> $b->batch->expiry_date,
            ]);

        $today = today();
        $rank = [];
        $value = ['raw' => '0', 'finished' => '0'];
        $batches = [];

        foreach ($balances as $balance) {
            $batch = $balance->batch;
            $group = $balance->item->item_type === ItemType::FinishedGood ? 'finished' : 'raw';
            $daysLeft = $batch->expiry_date ? (int) $today->diffInDays($batch->expiry_date, false) : null;
            $value[$group] = bcadd($value[$group], $balance->value, 2);

            $fefoKey = "{$balance->item_id}-{$balance->warehouse_id}";
            $usable = $batch->status === BatchStatus::Available;

            $batches[] = [
                'item' => $balance->item->name,
                'warehouse' => $balance->warehouse->name,
                'batch' => $batch->code,
                'expiry' => $batch->expiry_date?->toDateString(),
                'daysLeft' => $daysLeft,
                'qty' => (float) $balance->qty,
                'unit' => $balance->item->uom->code,
                'value' => (float) $balance->value,
                'fefoRank' => $usable ? ($rank[$fefoKey] = ($rank[$fefoKey] ?? 0) + 1) : null,
                'state' => match (true) {
                    $batch->status === BatchStatus::Quarantine => 'quarantine',
                    $batch->status === BatchStatus::Rejected => 'rejected',
                    $daysLeft !== null && $daysLeft <= self::EXPIRING_DAYS => 'expiring',
                    default => 'available',
                },
                'group' => $group,
            ];
        }

        return [
            'tiles' => [
                ['label' => 'Nilai bahan dan kemasan', 'kind' => 'money', 'value' => (float) $value['raw']],
                ['label' => 'Nilai barang jadi', 'kind' => 'money', 'value' => (float) $value['finished']],
                ['label' => 'Bets aktif', 'kind' => 'count', 'value' => count($batches)],
                ['label' => 'Bets karantina QC', 'kind' => 'count', 'value' => count(array_filter($batches, fn ($b) => $b['state'] === 'quarantine'))],
            ],
            'batches' => $batches,
        ];
    }
}
