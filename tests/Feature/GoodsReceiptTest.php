<?php

use App\Kernel\GeneralLedger\GlEntry;
use App\Kernel\StockLedger\StockBalance;
use App\Kernel\StockLedger\StockLedgerEntry;
use App\Models\User;
use App\Modules\Inventory\Enums\BatchStatus;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Item;
use App\Modules\Purchasing\Actions\CreatePurchaseOrder;
use App\Modules\Purchasing\Actions\SubmitPurchaseOrder;
use App\Modules\Purchasing\Models\GoodsReceipt;
use App\Modules\Purchasing\Models\PurchaseOrder;
use App\Modules\Purchasing\Models\Supplier;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\OpeningBalanceSeeder;
use Database\Seeders\PurchaseOrderSeeder;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, DemoUserSeeder::class, MasterDataSeeder::class, OpeningBalanceSeeder::class, PurchaseOrderSeeder::class]);

    $this->as = fn (string $role) => $this->actingAs(User::where('email', "demo.{$role}@aramu.test")->firstOrFail());
    // PO-2026-00001 final: RM-KUNYIT 80 @ 15.000 (1.200.000), RM-LEMON 40 @ 25.000 (1.000.000) => total 2.200.000.
    $this->po = PurchaseOrder::where('number', 'PO-2026-00001')->with('lines.item')->firstOrFail();
    $this->make = function (?PurchaseOrder $po = null) {
        $target = $po ?? $this->po;
        ($this->as)('gudang')->post("/purchasing/purchase-orders/{$target->id}/goods-receipts")->assertRedirect();

        return GoodsReceipt::latest('id')->with('lines')->firstOrFail();
    };
    $this->update = fn (GoodsReceipt $receipt, array $data) => ($this->as)('gudang')->put("/purchasing/goods-receipts/{$receipt->id}", $data + [
        'posting_date' => '2026-11-25',
        'lines' => $receipt->lines->map(fn ($line) => [
            'id' => $line->id,
            'batch_code' => $line->batch_code,
            'expiry_date' => '2027-11-25',
            'qty' => $line->qty,
        ])->all(),
    ]);
    $this->submit = fn (GoodsReceipt $receipt) => ($this->as)('gudang')->post("/purchasing/goods-receipts/{$receipt->id}/submit");
});

it('membuat draf dari PO final sebesar sisa qty', function () {
    $receipt = ($this->make)();

    expect($receipt->number)->toBe('GRN-2026-00001')
        ->and($receipt->source_id)->toBe($this->po->id)
        ->and($receipt->supplier_id)->toBe($this->po->supplier_id)
        ->and($receipt->lines)->toHaveCount(2);
});

it('mencatat dua penerimaan sebagian sampai PO Selesai dan menolak penerimaan baru', function () {
    $first = ($this->make)();
    $firstLines = $first->lines->map(fn ($line) => [
        'id' => $line->id,
        'batch_code' => "B1-{$line->id}",
        'expiry_date' => '2027-11-25',
        'qty' => $line->item->code === 'RM-KUNYIT' ? '30' : '15',
    ])->all();
    ($this->update)($first, ['lines' => $firstLines])->assertRedirect()->assertSessionHasNoErrors();
    ($this->submit)($first)->assertInertiaFlash('toast.kind', 'success');

    expect($this->po->fresh()->receiptStatus())->toBe('Sebagian');

    $second = ($this->make)();
    $secondQty = $second->lines->mapWithKeys(fn ($line) => [$line->item->code => $line->qty])->all();
    expect($secondQty['RM-KUNYIT'])->toBe('50.0000')
        ->and($secondQty['RM-LEMON'])->toBe('25.0000');

    ($this->submit)($second)->assertInertiaFlash('toast.kind', 'success');

    expect($this->po->fresh()->receiptStatus())->toBe('Selesai');
    ($this->as)('gudang')->post("/purchasing/purchase-orders/{$this->po->id}/goods-receipts")->assertInertiaFlash('toast.kind', 'error');
    expect(GoodsReceipt::count())->toBe(2);
});

it('menolak qty melebihi sisa PO, dengan draf lain ikut dihitung', function () {
    $first = ($this->make)();
    $kunyit = $first->lines->firstWhere('item.code', 'RM-KUNYIT');

    ($this->update)($first, ['lines' => [
        ['id' => $kunyit->id, 'batch_code' => 'B-OVER', 'expiry_date' => '2027-11-25', 'qty' => '81'],
    ]])->assertInertiaFlash('toast.kind', 'error');

    expect($kunyit->fresh()->qty)->toBe('80.0000');

    ($this->update)($first, ['lines' => [
        ['id' => $kunyit->id, 'batch_code' => 'B-PART', 'expiry_date' => '2027-11-25', 'qty' => '30'],
    ]])->assertRedirect();

    $second = ($this->make)();
    $kunyit2 = $second->lines->firstWhere('item.code', 'RM-KUNYIT');
    ($this->update)($second, ['lines' => [
        ['id' => $kunyit2->id, 'batch_code' => 'B-OVER2', 'expiry_date' => '2027-11-25', 'qty' => '60'],
    ]])->assertInertiaFlash('toast.kind', 'error');

    expect($kunyit2->fresh()->qty)->toBe('50.0000');
});

it('memperbarui moving average setelah dua penerimaan dengan harga berbeda', function () {
    $staff = User::where('email', 'demo.pengadaan@aramu.test')->firstOrFail();
    $manager = User::where('email', 'demo.manajer@aramu.test')->firstOrFail();
    $supplier = Supplier::firstOrFail();
    $item = Item::where('code', 'RM-JAHE')->firstOrFail();

    // Kosongkan dulu ekspektasi saldo awal dengan menghitung dari saldo berjalan sebelum tes.
    $beforeQty = (string) StockBalance::where('item_id', $item->id)->sum('qty');
    $beforeVal = (string) StockBalance::where('item_id', $item->id)->sum('value');

    $po1 = app(CreatePurchaseOrder::class)->handle([
        'supplier_id' => $supplier->id,
        'posting_date' => '2026-11-20',
        'lines' => [['item_id' => $item->id, 'qty' => 10, 'rate' => 20000]],
    ], $staff);
    app(SubmitPurchaseOrder::class)->handle($po1, $manager);

    $po2 = app(CreatePurchaseOrder::class)->handle([
        'supplier_id' => $supplier->id,
        'posting_date' => '2026-11-21',
        'lines' => [['item_id' => $item->id, 'qty' => 10, 'rate' => 30000]],
    ], $staff);
    app(SubmitPurchaseOrder::class)->handle($po2, $manager);

    $grn1 = ($this->make)($po1);
    ($this->update)($grn1, ['lines' => [['id' => $grn1->lines->first()->id, 'batch_code' => 'MA-01', 'expiry_date' => '2027-11-20', 'qty' => '10']]]);
    ($this->submit)($grn1);

    $grn2 = ($this->make)($po2);
    ($this->update)($grn2, ['lines' => [['id' => $grn2->lines->first()->id, 'batch_code' => 'MA-02', 'expiry_date' => '2027-11-21', 'qty' => '10']]]);
    ($this->submit)($grn2);

    $afterQty = bcadd((string) StockBalance::where('item_id', $item->id)->sum('qty'), '0', 4);
    $afterVal = bcadd((string) StockBalance::where('item_id', $item->id)->sum('value'), '0', 2);
    $expectedQty = bcadd($beforeQty, '20', 4);
    $expectedVal = bcadd($beforeVal, '500000', 2);

    expect($afterQty)->toBe($expectedQty)
        ->and($afterVal)->toBe($expectedVal)
        ->and(Batch::where('code', 'MA-01')->value('status'))->toBe(BatchStatus::Available)
        ->and(Batch::where('code', 'MA-02')->value('expiry_date')->toDateString())->toBe('2027-11-21');
});

it('menulis jurnal 1301 lawan 2102 yang seimbang dan membalik stok serta jurnal saat batal', function () {
    $receipt = ($this->make)();
    ($this->submit)($receipt)->assertRedirect();

    $journal = GlEntry::where('voucher_number', $receipt->number)->with('account')->get()->keyBy('account.code');
    expect($journal['1301']->debit)->toBe('2200000.00')
        ->and($journal['2102']->credit)->toBe('2200000.00');

    expect(StockLedgerEntry::where('voucher_number', $receipt->number)->count())->toBe(2);

    // PO tidak bisa dibatalkan selama ada GRN final.
    ($this->as)('manajer')->post("/purchasing/purchase-orders/{$this->po->id}/cancel")->assertInertiaFlash('toast.kind', 'error');

    ($this->as)('manajer')->post("/purchasing/goods-receipts/{$receipt->id}/cancel")->assertRedirect();

    $glEntries = GlEntry::where('voucher_number', $receipt->number);
    expect($glEntries->count())->toBe(4)
        ->and((float) $glEntries->selectRaw('SUM(debit) - SUM(credit) AS net')->value('net'))->toBe(0.0);

    $sleEntries = StockLedgerEntry::where('voucher_number', $receipt->number);
    expect($sleEntries->count())->toBe(4)
        ->and((float) $sleEntries->selectRaw('SUM(qty) AS net')->value('net'))->toBe(0.0);

    expect($this->po->fresh()->receiptStatus())->toBe('Belum diterima');
});

it('amend dari Penerimaan Barang yang dibatalkan membuat draf -1', function () {
    $receipt = ($this->make)();
    ($this->submit)($receipt);
    ($this->as)('manajer')->post("/purchasing/goods-receipts/{$receipt->id}/cancel");
    ($this->as)('gudang')->post("/purchasing/goods-receipts/{$receipt->id}/amend")->assertRedirect();

    $draft = GoodsReceipt::where('amended_from_id', $receipt->id)->sole();
    expect($draft->number)->toBe('GRN-2026-00001-1')
        ->and($draft->source_id)->toBe($this->po->id)
        ->and($draft->lines)->toHaveCount(2);
});

it('menolak dengan 403 setiap peran tanpa izin', function (string $permission, Closure $request) {
    $receipt = ($this->make)();
    [$type, $action] = explode('.', $permission);
    $roles = array_diff(array_keys(config('aramu_permissions.roles')), config("aramu_permissions.documents.{$type}.{$action}"));

    foreach ($roles as $role) {
        $request(($this->as)($role), $receipt, $this->po)->assertForbidden();
    }
})->with([
    'lihat' => ['goods_receipt.view', fn ($test, $receipt) => $test->get("/purchasing/goods-receipts/{$receipt->id}")],
    'buat dari PO' => ['goods_receipt.create', fn ($test, $receipt, $po) => $test->post("/purchasing/purchase-orders/{$po->id}/goods-receipts")],
    'ubah' => ['goods_receipt.create', fn ($test, $receipt) => $test->put("/purchasing/goods-receipts/{$receipt->id}", [])],
    'finalkan' => ['goods_receipt.submit', fn ($test, $receipt) => $test->post("/purchasing/goods-receipts/{$receipt->id}/submit")],
    'batalkan' => ['goods_receipt.cancel', fn ($test, $receipt) => $test->post("/purchasing/goods-receipts/{$receipt->id}/cancel")],
]);

it('menampilkan status penerimaan dan tombol Buat Penerimaan Barang di PO', function () {
    ($this->as)('gudang')->get("/purchasing/purchase-orders/{$this->po->id}")->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('document.fields', fn ($fields) => collect($fields)->contains(fn ($field) => $field['label'] === 'Penerimaan' && $field['value'] === 'Belum diterima'))
            ->where('actions', fn ($actions) => collect($actions)->contains(fn ($action) => $action['key'] === 'next' && $action['url'] === "/purchasing/purchase-orders/{$this->po->id}/goods-receipts")));
});
