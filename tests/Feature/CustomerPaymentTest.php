<?php

use App\Kernel\Enums\DocStatus;
use App\Kernel\GeneralLedger\GlEntry;
use App\Models\User;
use App\Modules\Accounting\Models\Account;
use App\Modules\Sales\Models\CustomerPayment;
use App\Modules\Sales\Models\SalesInvoice;
use Database\Seeders\DeliveryNoteSeeder;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\OpeningBalanceSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SalesInvoiceSeeder;
use Database\Seeders\SalesOrderSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // INV-2026-00001 final dengan total tagihan 4.440.000.
    $this->seed([RolePermissionSeeder::class, DemoUserSeeder::class, MasterDataSeeder::class, OpeningBalanceSeeder::class, SalesOrderSeeder::class, DeliveryNoteSeeder::class, SalesInvoiceSeeder::class]);

    $this->as = fn (string $role) => $this->actingAs(User::where('email', "demo.{$role}@aramu.test")->firstOrFail());
    $this->invoice = SalesInvoice::where('number', 'INV-2026-00001')->firstOrFail();
    $this->make = function () {
        ($this->as)('keuangan')->post("/sales/sales-invoices/{$this->invoice->id}/customer-payments")->assertRedirect();

        return CustomerPayment::latest('id')->firstOrFail();
    };
    $this->update = fn (CustomerPayment $payment, array $data) => ($this->as)('keuangan')->put("/finance/customer-payments/{$payment->id}", $data + [
        'posting_date' => '2026-11-25',
        'account_id' => $payment->account_id,
        'amount' => $payment->amount,
    ]);
    $this->submit = fn (CustomerPayment $payment) => ($this->as)('keuangan')->post("/finance/customer-payments/{$payment->id}/submit");
});

it('membuat draf dari Faktur final sebesar sisa tagihan dan masuk ke Bank', function () {
    $payment = ($this->make)();

    expect($payment->number)->toBe('RCV-2026-00001')
        ->and($payment->source_id)->toBe($this->invoice->id)
        ->and($payment->customer_id)->toBe($this->invoice->customer_id)
        ->and($payment->amount)->toBe('4440000.00')
        ->and($payment->account->code)->toBe('1102');
});

it('mencatat pembayaran sebagian lalu lunas, dan menutup tombol Penerimaan Kas setelah lunas', function () {
    $first = ($this->make)();
    ($this->update)($first, ['amount' => '1000000'])->assertRedirect()->assertSessionHasNoErrors();
    ($this->submit)($first)->assertInertiaFlash('toast.kind', 'success');

    expect($this->invoice->fresh()->paymentStatus())->toBe('Sebagian');

    $second = ($this->make)();
    expect($second->amount)->toBe('3440000.00');
    ($this->submit)($second);

    expect($this->invoice->fresh()->paymentStatus())->toBe('Lunas');
    ($this->as)('keuangan')->post("/sales/sales-invoices/{$this->invoice->id}/customer-payments")->assertInertiaFlash('toast.kind', 'error');
    expect(CustomerPayment::count())->toBe(2);
});

it('menolak nilai di atas sisa tagihan, dengan draf lain ikut dihitung', function () {
    $first = ($this->make)();
    ($this->update)($first, ['amount' => '4440000.01'])
        ->assertInertiaFlash('toast.message', 'Nilai pembayaran melebihi sisa tagihan INV-2026-00001. Sisa yang bisa diterima: Rp 4.440.000.');
    expect($first->fresh()->amount)->toBe('4440000.00');

    ($this->update)($first, ['amount' => '1000000']);
    $second = ($this->make)();
    ($this->update)($second, ['amount' => '3500000'])->assertInertiaFlash('toast.kind', 'error');

    expect($second->fresh()->amount)->toBe('3440000.00');
});

it('hanya menerima akun Kas atau Bank', function () {
    $payment = ($this->make)();

    ($this->update)($payment, ['account_id' => Account::where('code', '1201')->value('id')])->assertSessionHasErrors('account_id');
});

it('menulis jurnal kas atau bank lawan piutang yang seimbang, dan membaliknya saat batal', function () {
    $payment = ($this->make)();
    ($this->update)($payment, ['account_id' => Account::where('code', '1101')->value('id')]);
    ($this->submit)($payment);

    $journal = GlEntry::where('voucher_number', $payment->number)->with('account')->get()->keyBy('account.code');
    expect($journal['1101']->debit)->toBe('4440000.00')
        ->and($journal['1201']->credit)->toBe('4440000.00');

    ($this->as)('manajer')->post("/sales/sales-invoices/{$this->invoice->id}/cancel")->assertInertiaFlash('toast.kind', 'error');
    ($this->as)('manajer')->post("/finance/customer-payments/{$payment->id}/cancel")->assertRedirect();

    $entries = GlEntry::where('voucher_number', $payment->number);
    expect($entries->count())->toBe(4)
        ->and((float) $entries->selectRaw('SUM(debit) - SUM(credit) AS net')->value('net'))->toBe(0.0)
        ->and($this->invoice->fresh()->paymentStatus())->toBe('Belum dibayar');

    ($this->as)('manajer')->post("/sales/sales-invoices/{$this->invoice->id}/cancel")->assertRedirect();
    expect($this->invoice->fresh()->status)->toBe(DocStatus::Cancelled);
});

it('menolak finalisasi kalau Faktur sumber sudah dibatalkan', function () {
    $payment = ($this->make)();
    ($this->as)('manajer')->post("/sales/sales-invoices/{$this->invoice->id}/cancel")->assertRedirect();

    ($this->submit)($payment)->assertInertiaFlash('toast.kind', 'error');

    expect($payment->fresh()->status)->toBe(DocStatus::Draft)
        ->and(GlEntry::where('voucher_number', $payment->number)->count())->toBe(0);
});

it('amend dari Penerimaan Kas yang dibatalkan membuat draf -1 dengan nilai yang sama', function () {
    $payment = ($this->make)();
    ($this->submit)($payment);
    ($this->as)('manajer')->post("/finance/customer-payments/{$payment->id}/cancel");
    ($this->as)('keuangan')->post("/finance/customer-payments/{$payment->id}/amend")->assertRedirect();

    $draft = CustomerPayment::where('amended_from_id', $payment->id)->sole();

    expect($draft->number)->toBe('RCV-2026-00001-1')
        ->and($draft->amount)->toBe('4440000.00')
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
    'lihat' => ['customer_payment.view', fn ($test, $payment) => $test->get("/finance/customer-payments/{$payment->id}")],
    'buat dari Faktur' => ['customer_payment.create', fn ($test, $payment, $invoice) => $test->post("/sales/sales-invoices/{$invoice->id}/customer-payments")],
    'ubah' => ['customer_payment.create', fn ($test, $payment) => $test->put("/finance/customer-payments/{$payment->id}", [])],
    'finalkan' => ['customer_payment.submit', fn ($test, $payment) => $test->post("/finance/customer-payments/{$payment->id}/submit")],
    'batalkan' => ['customer_payment.cancel', fn ($test, $payment) => $test->post("/finance/customer-payments/{$payment->id}/cancel")],
]);

it('menampilkan status pelunasan dan tombol Buat Penerimaan Kas di Faktur', function () {
    ($this->as)('keuangan')->get("/sales/sales-invoices/{$this->invoice->id}")->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('document.fields', fn ($fields) => collect($fields)->contains(fn ($field) => $field['label'] === 'Status pelunasan' && $field['value'] === 'Belum dibayar'))
            ->where('actions', fn ($actions) => collect($actions)->contains(fn ($action) => $action['key'] === 'next' && $action['url'] === "/sales/sales-invoices/{$this->invoice->id}/customer-payments")));

    $payment = ($this->make)();

    ($this->as)('keuangan')->get("/finance/customer-payments/{$payment->id}")->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('flow.2.no', 'INV-2026-00001')
            ->where('flow.3.current', true)
            ->where('document.lines.rows.0.amount', 4440000));
});
