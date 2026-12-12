<?php

use App\Kernel\Enums\DocStatus;
use App\Kernel\GeneralLedger\GlEntry;
use App\Kernel\StockLedger\StockBalance;
use App\Models\User;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Item;
use App\Modules\Inventory\Models\StockAdjustment;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\OpeningBalanceSeeder;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, DemoUserSeeder::class, MasterDataSeeder::class, OpeningBalanceSeeder::class]);

    $this->as = fn (string $role) => $this->actingAs(User::where('email', "demo.{$role}@aramu.test")->firstOrFail());
    $this->item = Item::where('code', 'RM-JAHE')->firstOrFail();
    $this->batch = Batch::where('item_id', $this->item->id)->firstOrFail();
});

it('memisahkan pembuat (Gudang) dan penyetuju (Manajer) serta menulis jurnal kurang dan lebih', function () {
    $before = (string) StockBalance::where('batch_id', $this->batch->id)->value('qty');

    // Penyesuaian kurang (out)
    ($this->as)('gudang')->post('/inventory/stock-adjustments', [
        'posting_date' => '2026-11-25',
        'reason' => 'Rusak saat penyimpanan',
        'lines' => [[
            'item_id' => $this->item->id,
            'warehouse_id' => $this->item->default_warehouse_id,
            'batch_id' => $this->batch->id,
            'direction' => 'out',
            'qty' => 2,
            'rate' => 0,
        ]],
    ])->assertRedirect();

    $outAdj = StockAdjustment::latest('id')->firstOrFail();
    ($this->as)('gudang')->post("/inventory/stock-adjustments/{$outAdj->id}/submit")->assertForbidden();
    ($this->as)('manajer')->post("/inventory/stock-adjustments/{$outAdj->id}/submit")->assertRedirect();

    $outAdj->refresh();
    $glOut = GlEntry::where('voucher_number', $outAdj->number)->with('account')->get()->keyBy('account.code');
    expect($glOut['5201']->debit)->toBe($outAdj->total_value)
        ->and($glOut['1301']->credit)->toBe($outAdj->total_value)
        ->and(bcadd((string) StockBalance::where('batch_id', $this->batch->id)->value('qty'), '0', 4))
        ->toBe(bcsub($before, '2', 4));

    // Penyesuaian lebih (in)
    ($this->as)('gudang')->post('/inventory/stock-adjustments', [
        'posting_date' => '2026-11-26',
        'reason' => 'Temuan stock opname',
        'lines' => [[
            'item_id' => $this->item->id,
            'warehouse_id' => $this->item->default_warehouse_id,
            'batch_id' => $this->batch->id,
            'direction' => 'in',
            'qty' => 3,
            'rate' => 15000,
        ]],
    ])->assertRedirect();

    $inAdj = StockAdjustment::latest('id')->firstOrFail();
    ($this->as)('manajer')->post("/inventory/stock-adjustments/{$inAdj->id}/submit")->assertRedirect();

    $inAdj->refresh();
    $glIn = GlEntry::where('voucher_number', $inAdj->number)->with('account')->get()->keyBy('account.code');
    expect($glIn['1301']->debit)->toBe('45000.00')
        ->and($glIn['5201']->credit)->toBe('45000.00');

    // Batal penyesuaian lebih membalik stok dan jurnal
    ($this->as)('manajer')->post("/inventory/stock-adjustments/{$inAdj->id}/cancel")->assertRedirect();
    expect($inAdj->fresh()->status)->toBe(DocStatus::Cancelled)
        ->and((float) GlEntry::where('voucher_number', $inAdj->number)->selectRaw('SUM(debit) - SUM(credit) AS net')->value('net'))->toBe(0.0);
});
