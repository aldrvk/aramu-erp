<?php

namespace App\Modules\Inventory\Actions;

use App\Kernel\StockLedger\StockBalance;
use App\Kernel\StockLedger\StockLedgerEntry;
use App\Modules\Inventory\Enums\BatchStatus;
use App\Modules\Inventory\Enums\ItemType;
use App\Modules\Inventory\Models\Item;

/**
 * Saldo per bets dari stock_balances dan kartu stok per item dari stock_ledger_entries.
 */
class BuildStockReport
{
    private const EXPIRING_DAYS = 60;

    /** @return array<string, mixed> */
    public function handle(?int $itemId = null): array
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
            'items' => Item::orderBy('code')->get(['id', 'code', 'name']),
            'selectedItemId' => $itemId,
            'stockCard' => $this->stockCard($itemId),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function stockCard(?int $itemId): array
    {
        if (! $itemId) {
            return [];
        }

        $entries = StockLedgerEntry::with(['warehouse', 'batch', 'item.uom'])
            ->where('item_id', $itemId)
            ->orderBy('posting_date')
            ->orderBy('id')
            ->get();

        $running = '0.0000';
        $rows = [];
        foreach ($entries as $entry) {
            $running = bcadd($running, (string) $entry->qty, 4);
            $rows[] = [
                'id' => $entry->id,
                'date' => $entry->posting_date->toDateString(),
                'voucher' => $entry->voucher_number,
                'warehouse' => $entry->warehouse->name,
                'batch' => $entry->batch->code,
                'qty' => (float) $entry->qty,
                'unit' => $entry->item->uom->code,
                'value' => (float) $entry->value,
                'balance' => (float) $running,
            ];
        }

        return $rows;
    }
}
