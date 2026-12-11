<?php

use App\Kernel\Enums\DocStatus;
use App\Kernel\GeneralLedger\GlEntry;
use App\Models\User;
use App\Modules\Sales\Models\DeliveryNote;
use App\Modules\Sales\Models\SalesInvoice;
use Database\Seeders\DeliveryNoteSeeder;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\OpeningBalanceSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SalesOrderSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // DN-2026-00002: 120 Wedang Jahe RTD @25.000 dan 60 Sereh Lemon Brew @55.000, DPP 6.300.000.
    $this->seed([RolePermissionSeeder::class, DemoUserSeeder::class, MasterDataSeeder::class, OpeningBalanceSeeder::class, SalesOrderSeeder::class, DeliveryNoteSeeder::class]);

    $this->as = fn (string $role) => $this->actingAs(User::where('email', "demo.{$role}@aramu.test")->firstOrFail());
    $this->note = DeliveryNote::where('number', 'DN-2026-00002')->firstOrFail();
    $this->make = function () {
        ($this->as)('keuangan')->post("/sales/delivery-notes/{$this->note->id}/sales-invoices")->assertRedirect();

        return SalesInvoice::latest('id')->firstOrFail();
    };
    $this->submit = fn (SalesInvoice $invoice) => ($this->as)('keuangan')->post("/sales/sales-invoices/{$invoice->id}/submit");
});

it('membuat draf dari Surat Jalan dengan harga SO dan PPN 11 persen dari DPP', function () {
    $invoice = ($this->make)();

    expect($invoice->number)->toBe('INV-2026-00001')
        ->and($invoice->source_id)->toBe($this->note->id)
        ->and($invoice->lines()->pluck('amount')->all())->toBe(['3000000.00', '3300000.00'])
        ->and($invoice->subtotal)->toBe('6300000.00')
        ->and($invoice->tax)->toBe('693000.00')
        ->and($invoice->total)->toBe('6993000.00');
});

it('menulis jurnal piutang, penjualan, dan PPN Keluaran yang seimbang saat difinalkan', function () {
    $invoice = ($this->make)();
    ($this->submit)($invoice)->assertRedirect()->assertInertiaFlash('toast.kind', 'success');

    $journal = GlEntry::where('voucher_number', $invoice->number)->with('account')->get()->keyBy('account.code');

    expect($invoice->fresh()->status)->toBe(DocStatus::Submitted)
        ->and($journal['1201']->debit)->toBe('6993000.00')
        ->and($journal['4101']->credit)->toBe('6300000.00')
        ->and($journal['2201']->credit)->toBe('693000.00');
});

it('menolak Faktur kedua untuk Surat Jalan yang sama, termasuk lewat amend', function () {
    $first = ($this->make)();
    ($this->as)('keuangan')->post("/sales/delivery-notes/{$this->note->id}/sales-invoices")->assertInertiaFlash('toast.kind', 'error');

    ($this->submit)($first);
    ($this->as)('manajer')->post("/sales/sales-invoices/{$first->id}/cancel")->assertRedirect();
    $second = ($this->make)();

    ($this->as)('keuangan')->post("/sales/sales-invoices/{$first->id}/amend")->assertInertiaFlash('toast.message', 'DN-2026-00002 sudah punya Faktur INV-2026-00002. Batalkan Faktur itu dulu kalau perlu membuat ulang.');

    expect(SalesInvoice::where('status', '!=', DocStatus::Cancelled)->pluck('id')->all())->toBe([$second->id]);
});

it('membalik jurnal saat batal, dan Surat Jalan tidak bisa dibatalkan selama Faktur final', function () {
    $invoice = ($this->make)();
    ($this->submit)($invoice);

    ($this->as)('manajer')->post("/sales/delivery-notes/{$this->note->id}/cancel")->assertInertiaFlash('toast.kind', 'error');
    ($this->as)('manajer')->post("/sales/sales-invoices/{$invoice->id}/cancel")->assertRedirect();

    $entries = GlEntry::where('voucher_number', $invoice->number);

    expect($entries->count())->toBe(6)
        ->and((float) $entries->selectRaw('SUM(debit) - SUM(credit) AS net')->value('net'))->toBe(0.0)
        ->and(GlEntry::where('voucher_number', $invoice->number)->where('is_reversal', true)->count())->toBe(3);

    ($this->as)('manajer')->post("/sales/delivery-notes/{$this->note->id}/cancel")->assertRedirect();
    expect($this->note->fresh()->status)->toBe(DocStatus::Cancelled);
});

it('menolak finalisasi kalau Surat Jalan sumber sudah dibatalkan', function () {
    $invoice = ($this->make)();
    ($this->as)('manajer')->post("/sales/delivery-notes/{$this->note->id}/cancel")->assertRedirect();

    ($this->submit)($invoice)->assertInertiaFlash('toast.kind', 'error');

    expect($invoice->fresh()->status)->toBe(DocStatus::Draft)
        ->and(GlEntry::where('voucher_number', $invoice->number)->count())->toBe(0);
});

it('amend dari Faktur yang dibatalkan membuat draf -1 dengan baris dan total yang sama', function () {
    $invoice = ($this->make)();
    ($this->submit)($invoice);
    ($this->as)('manajer')->post("/sales/sales-invoices/{$invoice->id}/cancel");
    ($this->as)('keuangan')->post("/sales/sales-invoices/{$invoice->id}/amend")->assertRedirect();

    $draft = SalesInvoice::where('amended_from_id', $invoice->id)->sole();

    expect($draft->number)->toBe('INV-2026-00001-1')
        ->and($draft->total)->toBe('6993000.00')
        ->and($draft->lines()->count())->toBe(2);
});

it('menolak dengan 403 setiap peran tanpa izin', function (string $permission, Closure $request) {
    $invoice = ($this->make)();
    [$type, $action] = explode('.', $permission);
    $roles = array_diff(array_keys(config('aramu_permissions.roles')), config("aramu_permissions.documents.{$type}.{$action}"));

    foreach ($roles as $role) {
        $request(($this->as)($role), $invoice, $this->note)->assertForbidden();
    }
})->with([
    'lihat' => ['sales_invoice.view', fn ($test, $invoice) => $test->get("/sales/sales-invoices/{$invoice->id}")],
    'buat dari Surat Jalan' => ['sales_invoice.create', fn ($test, $invoice, $note) => $test->post("/sales/delivery-notes/{$note->id}/sales-invoices")],
    'ubah' => ['sales_invoice.create', fn ($test, $invoice) => $test->put("/sales/sales-invoices/{$invoice->id}", [])],
    'finalkan' => ['sales_invoice.submit', fn ($test, $invoice) => $test->post("/sales/sales-invoices/{$invoice->id}/submit")],
    'batalkan' => ['sales_invoice.cancel', fn ($test, $invoice) => $test->post("/sales/sales-invoices/{$invoice->id}/cancel")],
]);

it('menampilkan alur SO, Surat Jalan, Faktur dan tombol Buat Faktur yang terkunci setelah ada Faktur', function () {
    $invoice = ($this->make)();

    ($this->as)('keuangan')->get("/sales/sales-invoices/{$invoice->id}")->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('flow.0.no', 'SO-2026-00002')
            ->where('flow.1.no', 'DN-2026-00002')
            ->where('flow.2.current', true)
            ->where('document.totals.2.amount', 6993000));

    ($this->as)('keuangan')->get("/sales/delivery-notes/{$this->note->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->where('actions.1.key', 'next')
            ->where('actions.1.blockedReason', fn ($reason) => str_contains($reason, 'sudah punya Faktur INV-2026-00001')));
});
