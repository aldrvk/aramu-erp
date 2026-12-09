<?php

use App\Kernel\GeneralLedger\GlEntry;
use App\Kernel\StockLedger\StockBalance;
use App\Modules\Inventory\Models\Item;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\OpeningBalanceSeeder;

beforeEach(fn () => $this->seed([MasterDataSeeder::class, OpeningBalanceSeeder::class]));

it('mencatat saldo awal lewat ledger dengan jurnal seimbang', function () {
    expect(GlEntry::sum('debit'))->toEqual(GlEntry::sum('credit'))
        ->and(StockBalance::count())->toBe(11);
});

it('menyamakan nilai persediaan di jurnal dengan saldo stok', function () {
    $finishedGoods = Item::where('code', 'like', 'FG-%')->pluck('id');
    $stockValue = StockBalance::whereIn('item_id', $finishedGoods)->sum('value');
    $journalValue = GlEntry::whereHas('account', fn ($q) => $q->where('code', '1302'))->sum('debit');

    expect($journalValue)->toEqual($stockValue)
        ->and(StockBalance::where('item_id', Item::where('code', 'FG-RTD-WJ')->value('id'))->sum('qty'))->toEqual(340);
});
