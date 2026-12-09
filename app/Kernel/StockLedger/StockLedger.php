<?php

namespace App\Kernel\StockLedger;

use App\Kernel\Decimal;
use App\Kernel\Voucher;
use App\Modules\Inventory\Enums\BatchStatus;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Item;
use App\Modules\Inventory\Models\Warehouse;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Satu-satunya pintu tulis ke stock_ledger_entries dan stock_balances.
 * Semua saldo satu item di satu gudang dikunci sebelum dibaca, karena moving average dihitung dari semuanya.
 */
final class StockLedger
{
    public function receive(Voucher $voucher, Batch $batch, Warehouse $warehouse, string $qty, string $rate): void
    {
        $this->assertPositive($qty);

        DB::transaction(function () use ($voucher, $batch, $warehouse, $qty, $rate) {
            StockBalance::firstOrCreate(
                ['warehouse_id' => $warehouse->id, 'batch_id' => $batch->id],
                ['item_id' => $batch->item_id],
            );
            $balance = $this->lock($batch->item_id, $warehouse->id)->firstWhere('batch_id', $batch->id);

            $this->apply($voucher, $balance, $qty, Decimal::round(bcmul($qty, $rate, 6), 2), false);
        });
    }

    /**
     * Mengeluarkan qty dari bets tertentu dengan biaya moving average. Mengembalikan nilai keluar.
     */
    public function issue(Voucher $voucher, Batch $batch, Warehouse $warehouse, string $qty): string
    {
        $this->assertPositive($qty);

        return DB::transaction(function () use ($voucher, $batch, $warehouse, $qty) {
            $balances = $this->lock($batch->item_id, $warehouse->id);
            $balance = $balances->firstWhere('batch_id', $batch->id)
                ?? throw new InsufficientStock("Bets {$batch->code} tidak ada di {$warehouse->name}.");

            return $this->issueFrom($voucher, $balances, $balance, $qty);
        });
    }

    /**
     * Mengeluarkan qty dari bets tersedia dengan kedaluwarsa terdekat. Bets karantina dan ditolak dilewati.
     *
     * @return list<array{batch_id: int, qty: string, value: string}>
     */
    public function issueFefo(Voucher $voucher, Item $item, Warehouse $warehouse, string $qty): array
    {
        $this->assertPositive($qty);

        return DB::transaction(function () use ($voucher, $item, $warehouse, $qty) {
            $balances = $this->lock($item->id, $warehouse->id)->load('batch');
            $candidates = $balances
                ->filter(fn (StockBalance $b) => bccomp($b->qty, '0', 4) > 0 && $b->batch->status === BatchStatus::Available)
                ->sortBy([
                    fn (StockBalance $a, StockBalance $b) => ($a->batch->expiry_date === null) <=> ($b->batch->expiry_date === null),
                    fn (StockBalance $a, StockBalance $b) => $a->batch->expiry_date <=> $b->batch->expiry_date,
                    fn (StockBalance $a, StockBalance $b) => $a->batch->code <=> $b->batch->code,
                ]);

            $available = $candidates->reduce(fn (string $sum, StockBalance $b) => bcadd($sum, $b->qty, 4), '0');
            if (bccomp($available, $qty, 4) < 0) {
                throw new InsufficientStock("Stok tersedia {$item->name} di {$warehouse->name} hanya {$available}, dibutuhkan {$qty}.");
            }

            $picks = [];
            $remaining = $qty;
            foreach ($candidates as $balance) {
                $take = bccomp($balance->qty, $remaining, 4) < 0 ? $balance->qty : $remaining;
                $value = $this->issueFrom($voucher, $balances, $balance, $take);
                $picks[] = ['batch_id' => $balance->batch_id, 'qty' => $take, 'value' => $value];
                $remaining = bcsub($remaining, $take, 4);

                if (bccomp($remaining, '0', 4) === 0) {
                    break;
                }
            }

            return $picks;
        });
    }

    /**
     * Menulis kebalikan semua baris voucher ini. Ditolak kalau stok yang masuk sudah terpakai.
     */
    public function reverse(Voucher $voucher): void
    {
        DB::transaction(function () use ($voucher) {
            $entries = StockLedgerEntry::where('voucher_type', $voucher->type)
                ->where('voucher_number', $voucher->number)
                ->orderByDesc('id')
                ->get();

            if ($entries->isEmpty()) {
                throw new InvalidArgumentException("Voucher {$voucher->number} tidak punya mutasi stok.");
            }
            if ($entries->contains('is_reversal', true)) {
                throw new InvalidArgumentException("Mutasi stok {$voucher->number} sudah dibalik.");
            }

            foreach ($entries as $entry) {
                $balance = $this->lock($entry->item_id, $entry->warehouse_id)->firstWhere('batch_id', $entry->batch_id);
                $this->apply($voucher, $balance, bcsub('0', $entry->qty, 4), bcsub('0', $entry->value, 2), true);
            }
        });
    }

    /** @return Collection<int, StockBalance> */
    private function lock(int $itemId, int $warehouseId): Collection
    {
        return StockBalance::where('item_id', $itemId)
            ->where('warehouse_id', $warehouseId)
            ->lockForUpdate()
            ->get();
    }

    /** @param Collection<int, StockBalance> $balances */
    private function issueFrom(Voucher $voucher, Collection $balances, StockBalance $balance, string $qty): string
    {
        $totalQty = $balances->reduce(fn (string $sum, StockBalance $b) => bcadd($sum, $b->qty, 4), '0');
        $totalValue = $balances->reduce(fn (string $sum, StockBalance $b) => bcadd($sum, $b->value, 2), '0');

        // Kalau semua stok item di gudang ini keluar, nilainya ikut habis tanpa sisa pembulatan.
        $value = bccomp($qty, $totalQty, 4) === 0
            ? $totalValue
            : Decimal::round(bcdiv(bcmul($qty, $totalValue, 6), $totalQty, 6), 2);

        $this->apply($voucher, $balance, bcsub('0', $qty, 4), bcsub('0', $value, 2), false);

        return $value;
    }

    private function apply(Voucher $voucher, StockBalance $balance, string $qty, string $value, bool $isReversal): void
    {
        $qtyAfter = bcadd($balance->qty, $qty, 4);

        if (bccomp($qtyAfter, '0', 4) < 0) {
            $balance->load('batch', 'warehouse');
            throw new InsufficientStock(
                "Stok bets {$balance->batch->code} di {$balance->warehouse->name} tinggal {$balance->qty}, tidak cukup untuk {$voucher->number}."
            );
        }

        $balance->update(['qty' => $qtyAfter, 'value' => bcadd($balance->value, $value, 2)]);

        StockLedgerEntry::create([
            'voucher_type' => $voucher->type,
            'voucher_number' => $voucher->number,
            'posting_date' => $voucher->postingDate,
            'item_id' => $balance->item_id,
            'warehouse_id' => $balance->warehouse_id,
            'batch_id' => $balance->batch_id,
            'qty' => $qty,
            'value' => $value,
            'qty_after' => $qtyAfter,
            'is_reversal' => $isReversal,
        ]);
    }

    private function assertPositive(string $qty): void
    {
        if (bccomp($qty, '0', 4) <= 0) {
            throw new InvalidArgumentException('Qty mutasi stok harus lebih dari nol.');
        }
    }
}
