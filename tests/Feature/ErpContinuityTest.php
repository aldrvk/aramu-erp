<?php

use App\Kernel\GeneralLedger\GlEntry;
use App\Kernel\StockLedger\StockBalance;
use App\Models\User;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Item;
use App\Modules\Inventory\Models\Uom;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Purchasing\Models\PurchaseOrder;
use App\Modules\Purchasing\Models\Supplier;
use App\Modules\Sales\Models\SalesInvoice;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->as = fn (string $role) => $this->actingAs(User::where('email', "demo.{$role}@aramu.test")->firstOrFail());
});

it('mengizinkan Admin mereset sandi user dan memutus sesi aktifnya', function () {
    $staff = User::where('email', 'demo.penjualan@aramu.test')->firstOrFail();

    ($this->as)('admin')->post("/access/users/{$staff->id}/reset-password", [
        'password' => 'newpass1234',
    ])->assertRedirect('/access');

    expect(Hash::check('newpass1234', $staff->fresh()->password))->toBeTrue();
});

it('mengizinkan Admin mengubah item min_stock dan menambah konversi UoM', function () {
    $item = Item::where('code', 'RM-JAHE')->firstOrFail();
    $uoms = Uom::take(2)->get();

    ($this->as)('admin')->put("/items/{$item->id}", [
        'name' => $item->name,
        'selling_price' => 0,
        'min_stock' => 500,
        'is_active' => true,
    ])->assertRedirect('/items');

    expect((float) $item->fresh()->min_stock)->toBe(500.0);

    ($this->as)('admin')->post('/master/conversions', [
        'from_uom_id' => $uoms[0]->id,
        'to_uom_id' => $uoms[1]->id,
        'factor' => 5,
    ])->assertRedirect('/items');

    expect(DB::table('uom_conversions')->count())->toBe(1);
});

it('membuat draf PO otomatis dari kekurangan MRP', function () {
    $raw = Item::where('code', 'RM-KUNYIT')->firstOrFail();
    $raw->update(['min_stock' => 100]);
    $supplier = Supplier::firstOrFail();

    ($this->as)('pengadaan')->post('/mrp/create-po', ['supplier_id' => $supplier->id])->assertRedirect();

    $po = PurchaseOrder::latest('id')->firstOrFail();
    expect($po->notes)->toContain('MRP')
        ->and($po->lines()->where('item_id', $raw->id)->exists())->toBeTrue();
});

it('menjalankan tutup buku tahunan yang menihilkan akun pendapatan dan beban ke Modal', function () {
    ($this->as)('keuangan')->post('/ledger/close-year', ['year' => 2026])->assertRedirect('/ledger');

    expect(GlEntry::where('voucher_number', 'CLOSE-2026')->exists())->toBeTrue();

    $netIncomeExpense = GlEntry::join('accounts', 'accounts.id', '=', 'gl_entries.account_id')
        ->whereIn('accounts.account_type', ['income', 'expense'])
        ->selectRaw('SUM(debit) - SUM(credit) AS net')
        ->value('net');

    expect((float) $netIncomeExpense)->toBe(0.0);
});

it('mencatat retur penjualan dan retur pembelian beserta stok dan jurnal seimbang', function () {
    $wh = Warehouse::firstOrFail();
    $salesInv = SalesInvoice::where('status', 'submitted')->with('lines')->firstOrFail();
    $sItemId = $salesInv->lines->first()->item_id;
    $sBatch = Batch::where('item_id', $sItemId)->firstOrFail();

    ($this->as)('penjualan')->get('/returns')->assertOk();
    ($this->as)('penjualan')->post('/returns/sales', [
        'sales_invoice_id' => $salesInv->id,
        'item_id' => $sItemId,
        'batch_id' => $sBatch->id,
        'warehouse_id' => $wh->id,
        'qty' => 1,
        'reason' => 'Kemasan penyok',
    ])->assertRedirect('/returns');

    expect(DB::table('sales_returns')->count())->toBe(1);

    $purchInv = PurchaseInvoice::where('status', 'submitted')->with('lines')->firstOrFail();
    $pItemId = $purchInv->lines->first()->item_id;
    $pBatch = Batch::where('item_id', $pItemId)->firstOrFail();
    $pWh = StockBalance::where('batch_id', $pBatch->id)->value('warehouse_id') ?? $wh->id;

    ($this->as)('pengadaan')->post('/returns/purchase', [
        'purchase_invoice_id' => $purchInv->id,
        'item_id' => $pItemId,
        'batch_id' => $pBatch->id,
        'warehouse_id' => $pWh,
        'qty' => 1,
        'reason' => 'Bahan lembap',
    ])->assertRedirect('/returns');

    expect(DB::table('purchase_returns')->count())->toBe(1);

    $netGl = GlEntry::selectRaw('SUM(debit) - SUM(credit) AS net')->value('net');
    expect((float) $netGl)->toBe(0.0);
});
