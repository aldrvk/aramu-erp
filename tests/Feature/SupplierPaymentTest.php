<?php

use App\Kernel\Enums\DocStatus;
use App\Kernel\GeneralLedger\GlEntry;
use App\Models\User;
use App\Modules\Accounting\Models\Account;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Purchasing\Models\SupplierPayment;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\GoodsReceiptSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\OpeningBalanceSeeder;
use Database\Seeders\PurchaseInvoiceSeeder;
use Database\Seeders\PurchaseOrderSeeder;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // PINV-2026-00001 final dengan total tagihan 2.442.000.
    $this->seed([RolePermissionSeeder::class, DemoUserSeeder::class, MasterDataSeeder::class, OpeningBalanceSeeder::class, PurchaseOrderSeeder::class, GoodsReceiptSeeder::class, PurchaseInvoiceSeeder::class]);

    $this->as = fn (string $role) => $this->actingAs(User::where('email', "demo.{$role}@aramu.test")->firstOrFail());
    $this->invoice = PurchaseInvoice::where('number', 'PINV-2026-00001')->firstOrFail();
    $this->make = function () {
        ($this->as)('keuangan')->post("/purchasing/purchase-invoices/{$this->invoice->id}/supplier-payments")->assertRedirect();

        return SupplierPayment::latest('id')->firstOrFail();
    };
    $this->update = fn (SupplierPayment $payment, array $data) => ($this->as)('keuangan')->put("/finance/supplier-payments/{$payment->id}", $data + [
        'posting_date' => '2026-11-25',
        'account_id' => $payment->account_id,
        'amount' => $payment->amount,
    ]);
    $this->submit = fn (SupplierPayment $payment) => ($this->as)('keuangan')->post("/finance/supplier-payments/{$payment->id}/submit");
});

it('membuat draf dari Tagihan final sebesar sisa hutang dan dibayar dari Bank', function () {
    $payment = ($this->make)();

    expect($payment->number)->toBe('PAY-2026-00001')
        ->and($payment->source_id)->toBe($this->invoice->id)
        ->and($payment->supplier_id)->toBe($this->invoice->supplier_id)
        ->and($payment->amount)->toBe('2442000.00')
        ->and($payment->account->code)->toBe('1102');
});

it('mencatat pembayaran sebagian lalu lunas, dan menutup tombol Pembayaran Pemasok setelah lunas', function () {
    $first = ($this->make)();
    ($this->update)($first, ['amount' => '1000000'])->assertRedirect()->assertSessionHasNoErrors();
    ($this->submit)($first)->assertInertiaFlash('toast.kind', 'success');

    expect($this->invoice->fresh()->paymentStatus())->toBe('Sebagian');

    $second = ($this->make)();
    expect($second->amount)->toBe('1442000.00');
    ($this->submit)($second);

    expect($this->invoice->fresh()->paymentStatus())->toBe('Lunas');
    ($this->as)('keuangan')->post("/purchasing/purchase-invoices/{$this->invoice->id}/supplier-payments")->assertInertiaFlash('toast.kind', 'error');
    expect(SupplierPayment::count())->toBe(2);
});

it('menolak nilai di atas sisa tagihan, dengan draf lain ikut dihitung', function () {
    $first = ($this->make)();
    ($this->update)($first, ['amount' => '2442000.01'])->assertInertiaFlash('toast.kind', 'error');
    expect($first->fresh()->amount)->toBe('2442000.00');

    ($this->update)($first, ['amount' => '1000000']);
    $second = ($this->make)();
    ($this->update)($second, ['amount' => '1500000'])->assertInertiaFlash('toast.kind', 'error');

    expect($second->fresh()->amount)->toBe('1442000.00');
});

it('hanya menerima akun Kas atau Bank', function () {
    $payment = ($this->make)();

    ($this->update)($payment, ['account_id' => Account::where('code', '2101')->value('id')])->assertSessionHasErrors('account_id');
});

it('menulis jurnal hutang lawan kas atau bank yang seimbang, dan membaliknya saat batal', function () {
    $payment = ($this->make)();
    ($this->update)($payment, ['account_id' => Account::where('code', '1101')->value('id')]);
    ($this->submit)($payment);

    $journal = GlEntry::where('voucher_number', $payment->number)->with('account')->get()->keyBy('account.code');
    expect($journal['2101']->debit)->toBe('2442000.00')
        ->and($journal['1101']->credit)->toBe('2442000.00');

    ($this->as)('manajer')->post("/purchasing/purchase-invoices/{$this->invoice->id}/cancel")->assertInertiaFlash('toast.kind', 'error');
    ($this->as)('manajer')->post("/finance/supplier-payments/{$payment->id}/cancel")->assertRedirect();

    $entries = GlEntry::where('voucher_number', $payment->number);
    expect($entries->count())->toBe(4)
        ->and((float) $entries->selectRaw('SUM(debit) - SUM(credit) AS net')->value('net'))->toBe(0.0)
        ->and($this->invoice->fresh()->paymentStatus())->toBe('Belum dibayar');

    ($this->as)('manajer')->post("/purchasing/purchase-invoices/{$this->invoice->id}/cancel")->assertRedirect();
    expect($this->invoice->fresh()->status)->toBe(DocStatus::Cancelled);
});

it('amend dari Pembayaran Pemasok yang dibatalkan membuat draf -1', function () {
    $payment = ($this->make)();
    ($this->submit)($payment);
    ($this->as)('manajer')->post("/finance/supplier-payments/{$payment->id}/cancel");
    ($this->as)('keuangan')->post("/finance/supplier-payments/{$payment->id}/amend")->assertRedirect();

    $draft = SupplierPayment::where('amended_from_id', $payment->id)->sole();
    expect($draft->number)->toBe('PAY-2026-00001-1')
        ->and($draft->amount)->toBe('2442000.00')
        ->and($draft->source_id)->toBe($this->invoice->id);
});

it('menolak dengan 403 setiap peran tanpa izin', function (string $permission, Closure $request) {
    $payment = ($this->make)();
    [$type, $action] = explode('.', $permission);
    $roles = array_diff(array_keys(config('aramu_permissions.roles')), config("aramu_permissions.documents.{$type}.{$action}"));

    foreach ($roles as $role) {
        $request(($this->as)($role), $payment, $this->invoice)->assertForbidden();
    }
})->with([
    'lihat' => ['supplier_payment.view', fn ($test, $payment) => $test->get("/finance/supplier-payments/{$payment->id}")],
    'buat dari Tagihan' => ['supplier_payment.create', fn ($test, $payment, $invoice) => $test->post("/purchasing/purchase-invoices/{$invoice->id}/supplier-payments")],
    'ubah' => ['supplier_payment.create', fn ($test, $payment) => $test->put("/finance/supplier-payments/{$payment->id}", [])],
    'finalkan' => ['supplier_payment.submit', fn ($test, $payment) => $test->post("/finance/supplier-payments/{$payment->id}/submit")],
    'batalkan' => ['supplier_payment.cancel', fn ($test, $payment) => $test->post("/finance/supplier-payments/{$payment->id}/cancel")],
]);

it('menampilkan status pelunasan dan tombol Buat Pembayaran Pemasok di Tagihan', function () {
    ($this->as)('keuangan')->get("/purchasing/purchase-invoices/{$this->invoice->id}")->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('document.fields', fn ($fields) => collect($fields)->contains(fn ($field) => $field['label'] === 'Pelunasan' && $field['value'] === 'Belum dibayar'))
            ->where('actions', fn ($actions) => collect($actions)->contains(fn ($action) => $action['key'] === 'next' && $action['url'] === "/purchasing/purchase-invoices/{$this->invoice->id}/supplier-payments")));

    $payment = ($this->make)();

    ($this->as)('keuangan')->get("/finance/supplier-payments/{$payment->id}")->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('flow.2.no', 'PINV-2026-00001')
            ->where('flow.3.current', true)
            ->where('document.lines.rows.0.amount', 2442000));
});
