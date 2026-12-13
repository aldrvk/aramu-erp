<?php

use App\Kernel\Enums\DocStatus;
use App\Kernel\GeneralLedger\GlEntry;
use App\Models\User;
use App\Modules\Purchasing\Models\GoodsReceipt;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\GoodsReceiptSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\OpeningBalanceSeeder;
use Database\Seeders\PurchaseOrderSeeder;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // GRN-2026-00001 final dari PO-2026-00001: DPP 2.200.000, PPN 242.000, total 2.442.000.
    $this->seed([RolePermissionSeeder::class, DemoUserSeeder::class, MasterDataSeeder::class, OpeningBalanceSeeder::class, PurchaseOrderSeeder::class, GoodsReceiptSeeder::class]);

    $this->as = fn (string $role) => $this->actingAs(User::where('email', "demo.{$role}@aramu.test")->firstOrFail());
    $this->receipt = GoodsReceipt::where('number', 'GRN-2026-00001')->firstOrFail();
    $this->make = function () {
        ($this->as)('keuangan')->post("/purchasing/goods-receipts/{$this->receipt->id}/purchase-invoices")->assertRedirect();

        return PurchaseInvoice::latest('id')->firstOrFail();
    };
    $this->submit = fn (PurchaseInvoice $invoice) => ($this->as)('keuangan')->post("/purchasing/purchase-invoices/{$invoice->id}/submit");
});

it('membuat draf Tagihan Pemasok dari Penerimaan Barang final dengan PPN Masukan 12% x 11/12', function () {
    $invoice = ($this->make)();

    expect($invoice->number)->toBe('PINV-2026-00001')
        ->and($invoice->source_id)->toBe($this->receipt->id)
        ->and($invoice->supplier_id)->toBe($this->receipt->supplier_id)
        ->and($invoice->subtotal)->toBe('2200000.00')
        ->and($invoice->tax)->toBe('242000.00')
        ->and($invoice->total)->toBe('2442000.00');
});

it('menolak Tagihan kedua dari Penerimaan Barang yang sama', function () {
    ($this->make)();

    ($this->as)('keuangan')->post("/purchasing/goods-receipts/{$this->receipt->id}/purchase-invoices")
        ->assertInertiaFlash('toast.kind', 'error');

    expect(PurchaseInvoice::count())->toBe(1);
});

it('menulis jurnal 2102 dan 1401 lawan 2101 yang seimbang, dan membaliknya saat batal', function () {
    $invoice = ($this->make)();
    ($this->submit)($invoice)->assertRedirect();

    $journal = GlEntry::where('voucher_number', $invoice->number)->with('account')->get()->keyBy('account.code');
    expect($journal['2102']->debit)->toBe('2200000.00')
        ->and($journal['1401']->debit)->toBe('242000.00')
        ->and($journal['2101']->credit)->toBe('2442000.00');

    // GRN tidak bisa dibatalkan selama Tagihan masih final.
    ($this->as)('manajer')->post("/purchasing/goods-receipts/{$this->receipt->id}/cancel")->assertInertiaFlash('toast.kind', 'error');

    ($this->as)('manajer')->post("/purchasing/purchase-invoices/{$invoice->id}/cancel")->assertRedirect();

    $entries = GlEntry::where('voucher_number', $invoice->number);
    expect($entries->count())->toBe(6)
        ->and((float) $entries->selectRaw('SUM(debit) - SUM(credit) AS net')->value('net'))->toBe(0.0);

    ($this->as)('manajer')->post("/purchasing/goods-receipts/{$this->receipt->id}/cancel")->assertRedirect();
    expect($this->receipt->fresh()->status)->toBe(DocStatus::Cancelled);
});

it('amend dari Tagihan Pemasok yang dibatalkan membuat draf -1', function () {
    $invoice = ($this->make)();
    ($this->submit)($invoice);
    ($this->as)('manajer')->post("/purchasing/purchase-invoices/{$invoice->id}/cancel");
    ($this->as)('keuangan')->post("/purchasing/purchase-invoices/{$invoice->id}/amend")->assertRedirect();

    $draft = PurchaseInvoice::where('amended_from_id', $invoice->id)->sole();
    expect($draft->number)->toBe('PINV-2026-00001-1')
        ->and($draft->total)->toBe('2442000.00')
        ->and($draft->lines)->toHaveCount(2);
});

it('menolak dengan 403 setiap peran tanpa izin', function (string $permission, Closure $request) {
    $invoice = ($this->make)();
    [$type, $action] = explode('.', $permission);
    $roles = array_diff(array_keys(config('aramu_permissions.roles')), config("aramu_permissions.documents.{$type}.{$action}"));

    foreach ($roles as $role) {
        $request(($this->as)($role), $invoice, $this->receipt)->assertForbidden();
    }
})->with([
    'lihat' => ['purchase_invoice.view', fn ($test, $invoice) => $test->get("/purchasing/purchase-invoices/{$invoice->id}")],
    'buat dari GRN' => ['purchase_invoice.create', fn ($test, $invoice, $receipt) => $test->post("/purchasing/goods-receipts/{$receipt->id}/purchase-invoices")],
    'ubah' => ['purchase_invoice.create', fn ($test, $invoice) => $test->put("/purchasing/purchase-invoices/{$invoice->id}", [])],
    'finalkan' => ['purchase_invoice.submit', fn ($test, $invoice) => $test->post("/purchasing/purchase-invoices/{$invoice->id}/submit")],
    'batalkan' => ['purchase_invoice.cancel', fn ($test, $invoice) => $test->post("/purchasing/purchase-invoices/{$invoice->id}/cancel")],
]);

it('menampilkan alur dokumen di detail Tagihan Pemasok', function () {
    $invoice = ($this->make)();

    ($this->as)('keuangan')->get("/purchasing/purchase-invoices/{$invoice->id}")->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('flow.0.no', 'PO-2026-00001')
            ->where('flow.1.no', 'GRN-2026-00001')
            ->where('flow.2.current', true));
});
