<?php

use App\Kernel\StockLedger\InsufficientStock;
use App\Kernel\StockLedger\StockBalance;
use App\Kernel\StockLedger\StockLedger;
use App\Kernel\StockLedger\StockLedgerEntry;
use App\Kernel\Voucher;
use App\Modules\Inventory\Enums\BatchStatus;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Item;
use App\Modules\Inventory\Models\Warehouse;
use Database\Seeders\MasterDataSeeder;

beforeEach(function () {
    $this->seed(MasterDataSeeder::class);
    $this->stock = new StockLedger;
    $this->item = Item::where('code', 'FG-RTD-WJ')->firstOrFail();
    $this->warehouse = Warehouse::where('code', 'WH-FG')->firstOrFail();
    $this->batchA = Batch::where('code', 'WJR-260910-A')->firstOrFail();
    $this->batchB = Batch::where('code', 'WJR-261015-B')->firstOrFail();
    $this->voucher = fn (string $number) => new Voucher('test', $number, '2026-12-01');
});

function stockQty(Batch $batch): string
{
    return StockBalance::where('batch_id', $batch->id)->value('qty');
}

it('menghitung biaya keluar dengan moving average per item dan gudang', function () {
    $this->stock->receive(($this->voucher)('IN-1'), $this->batchA, $this->warehouse, '10', '100');
    $this->stock->receive(($this->voucher)('IN-2'), $this->batchB, $this->warehouse, '10', '200');

    expect($this->stock->issue(($this->voucher)('OUT-1'), $this->batchA, $this->warehouse, '5'))->toBe('750.00')
        ->and($this->stock->issue(($this->voucher)('OUT-2'), $this->batchB, $this->warehouse, '10'))->toBe('1500.00')
        ->and(StockBalance::sum('value'))->toEqual(750);
});

it('menolak stok negatif tanpa menulis mutasi', function () {
    $this->stock->receive(($this->voucher)('IN-1'), $this->batchA, $this->warehouse, '10', '100');

    expect(fn () => $this->stock->issue(($this->voucher)('OUT-1'), $this->batchA, $this->warehouse, '11'))
        ->toThrow(InsufficientStock::class);

    expect(stockQty($this->batchA))->toBe('10.0000')
        ->and(StockLedgerEntry::count())->toBe(1);
});

it('mengeluarkan stok dengan FEFO dan melewati bets karantina', function () {
    $quarantined = Batch::create([
        'code' => 'WJR-261120-A', 'item_id' => $this->item->id,
        'expiry_date' => '2027-01-01', 'status' => BatchStatus::Quarantine,
    ]);
    $this->stock->receive(($this->voucher)('IN-1'), $this->batchB, $this->warehouse, '30', '100');
    $this->stock->receive(($this->voucher)('IN-2'), $this->batchA, $this->warehouse, '20', '100');
    $this->stock->receive(($this->voucher)('IN-3'), $quarantined, $this->warehouse, '50', '100');

    $picks = $this->stock->issueFefo(($this->voucher)('DN-1'), $this->item, $this->warehouse, '25');

    expect(array_column($picks, 'batch_id'))->toBe([$this->batchA->id, $this->batchB->id])
        ->and(array_column($picks, 'qty'))->toBe(['20.0000', '5.0000'])
        ->and(stockQty($quarantined))->toBe('50.0000');
});

it('menolak FEFO kalau stok tersedia tidak cukup walaupun ada bets karantina', function () {
    $this->batchB->update(['status' => BatchStatus::Rejected]);
    $this->stock->receive(($this->voucher)('IN-1'), $this->batchA, $this->warehouse, '10', '100');
    $this->stock->receive(($this->voucher)('IN-2'), $this->batchB, $this->warehouse, '10', '100');

    $this->stock->issueFefo(($this->voucher)('DN-1'), $this->item, $this->warehouse, '15');
})->throws(InsufficientStock::class, 'hanya 10');

it('membalik mutasi saat batal', function () {
    $this->stock->receive(($this->voucher)('IN-1'), $this->batchA, $this->warehouse, '10', '100');
    $this->stock->reverse(($this->voucher)('IN-1'));

    expect(stockQty($this->batchA))->toBe('0.0000')
        ->and(StockLedgerEntry::where('is_reversal', true)->value('qty'))->toBe('-10.0000');
});

it('menolak pembatalan penerimaan yang stoknya sudah terpakai', function () {
    $this->stock->receive(($this->voucher)('IN-1'), $this->batchA, $this->warehouse, '10', '100');
    $this->stock->issue(($this->voucher)('OUT-1'), $this->batchA, $this->warehouse, '4');

    $this->stock->reverse(($this->voucher)('IN-1'));
})->throws(InsufficientStock::class);
