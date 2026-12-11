<?php

use App\Kernel\Enums\DocStatus;
use App\Kernel\GeneralLedger\GlEntry;
use App\Kernel\StockLedger\StockBalance;
use App\Models\User;
use App\Modules\Inventory\Enums\BatchStatus;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Item;
use App\Modules\Sales\Actions\CreateSalesOrder;
use App\Modules\Sales\Actions\SubmitSalesOrder;
use App\Modules\Sales\Models\Customer;
use App\Modules\Sales\Models\DeliveryNote;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\OpeningBalanceSeeder;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, DemoUserSeeder::class, MasterDataSeeder::class, OpeningBalanceSeeder::class]);

    $this->user = fn (string $role) => User::where('email', "demo.{$role}@aramu.test")->firstOrFail();
    $this->as = fn (string $role) => $this->actingAs(($this->user)($role));

    // SO final: 120 Wedang Jahe RTD (stok 40 + 300 di dua bets) dan 60 Sereh Lemon Brew.
    $sales = ($this->user)('penjualan');
    $this->order = app(SubmitSalesOrder::class)->handle(app(CreateSalesOrder::class)->handle([
        'customer_id' => Customer::where('code', 'CUS-001')->value('id'),
        'posting_date' => '2026-12-01',
        'lines' => [
            ['item_id' => Item::where('code', 'FG-RTD-WJ')->value('id'), 'qty' => '120', 'rate' => '25000'],
            ['item_id' => Item::where('code', 'FG-BRW-SL')->value('id'), 'qty' => '60', 'rate' => '55000'],
        ],
    ], $sales), $sales);

    $this->make = function () {
        ($this->as)('gudang')->post("/sales/sales-orders/{$this->order->id}/delivery-notes")->assertRedirect();

        return DeliveryNote::with('lines')->latest('id')->firstOrFail();
    };
    $this->qtyPayload = fn (DeliveryNote $note, array $qty) => [
        'posting_date' => '2026-12-02',
        'lines' => collect($qty)->map(fn ($q, $i) => ['id' => $note->lines[$i]->id, 'qty' => $q])->values()->all(),
    ];
    $this->submit = fn (DeliveryNote $note) => ($this->as)('gudang')->post("/sales/delivery-notes/{$note->id}/submit");
});

function batchQty(string $code): string
{
    return StockBalance::where('batch_id', Batch::where('code', $code)->value('id'))->value('qty');
}

it('membuat draf dari SO final dengan qty sebesar sisa per baris', function () {
    $note = ($this->make)();

    expect($note->number)->toBe('DN-2026-00001')
        ->and($note->source_type)->toBe('sales_order')
        ->and($note->source_id)->toBe($this->order->id)
        ->and($note->lines->pluck('qty')->all())->toBe(['120.0000', '60.0000']);
});

it('mengeluarkan stok dengan FEFO dan menulis jurnal HPP yang seimbang saat difinalkan', function () {
    $note = ($this->make)();
    ($this->submit)($note)->assertRedirect()->assertInertiaFlash('toast.kind', 'success');

    // HPP = 120 x 7.090 + 60 x 21.400
    $journal = GlEntry::where('voucher_number', $note->number)->with('account')->get()->keyBy('account.code');

    expect($note->fresh()->status)->toBe(DocStatus::Submitted)
        ->and(batchQty('WJR-260910-A'))->toBe('0.0000')
        ->and(batchQty('WJR-261015-B'))->toBe('220.0000')
        ->and(batchQty('SLB-260912-A'))->toBe('90.0000')
        ->and($journal['5101']->debit)->toBe('2134800.00')
        ->and($journal['1302']->credit)->toBe('2134800.00');
});

it('melewati bets karantina dan menolak kalau stok tersedia tidak cukup', function () {
    Batch::where('code', 'WJR-261015-B')->update(['status' => BatchStatus::Quarantine]);
    $note = ($this->make)();

    ($this->submit)($note)->assertInertiaFlash('toast.kind', 'error');

    expect($note->fresh()->status)->toBe(DocStatus::Draft)
        ->and(batchQty('WJR-260910-A'))->toBe('40.0000')
        ->and(GlEntry::where('voucher_number', $note->number)->count())->toBe(0);
});

it('mengirim sebagian, menghitung sisa, lalu menandai SO selesai', function () {
    $first = ($this->make)();
    ($this->as)('gudang')->put("/sales/delivery-notes/{$first->id}", ($this->qtyPayload)($first, ['50']))->assertRedirect();
    ($this->submit)($first);

    $second = ($this->make)();
    expect($second->lines->pluck('qty')->all())->toBe(['70.0000', '60.0000'])
        ->and($this->order->fresh()->deliveryStatus())->toBe('Sebagian');

    ($this->submit)($second);

    expect($this->order->fresh()->deliveryStatus())->toBe('Selesai')
        ->and($this->order->fresh()->nextBlockedReason())->toContain('sudah masuk Surat Jalan');
});

it('menolak qty melebihi sisa SO termasuk yang sudah ada di draf lain', function () {
    $draft = ($this->make)();
    ($this->as)('gudang')->post("/sales/sales-orders/{$this->order->id}/delivery-notes")->assertInertiaFlash('toast.kind', 'error');

    ($this->as)('gudang')->put("/sales/delivery-notes/{$draft->id}", ($this->qtyPayload)($draft, ['121', '60']))
        ->assertInertiaFlash('toast.message', 'Qty Wedang Jahe RTD 5x100 ml melebihi sisa SO-2026-00001. Sisa yang bisa dikirim: 120.');

    expect($draft->lines()->first()->qty)->toBe('120.0000');
});

it('membalik stok dan jurnal saat batal, dan SO tidak bisa dibatalkan selama Surat Jalan final', function () {
    $note = ($this->make)();
    ($this->submit)($note);

    ($this->as)('manajer')->post("/sales/sales-orders/{$this->order->id}/cancel")->assertInertiaFlash('toast.kind', 'error');
    ($this->as)('manajer')->post("/sales/delivery-notes/{$note->id}/cancel")->assertRedirect();

    $net = GlEntry::where('voucher_number', $note->number)->selectRaw('SUM(debit) - SUM(credit) AS net')->value('net');

    expect($note->fresh()->status)->toBe(DocStatus::Cancelled)
        ->and(batchQty('WJR-260910-A'))->toBe('40.0000')
        ->and(GlEntry::where('voucher_number', $note->number)->count())->toBe(4)
        ->and((float) $net)->toBe(0.0)
        ->and($this->order->fresh()->status)->toBe(DocStatus::Submitted);

    ($this->as)('manajer')->post("/sales/sales-orders/{$this->order->id}/cancel")->assertRedirect();
    expect($this->order->fresh()->status)->toBe(DocStatus::Cancelled);
});

it('amend membuat draf -1 dengan baris tersalin', function () {
    $note = ($this->make)();
    ($this->submit)($note);
    ($this->as)('manajer')->post("/sales/delivery-notes/{$note->id}/cancel");
    ($this->as)('gudang')->post("/sales/delivery-notes/{$note->id}/amend")->assertRedirect();

    $draft = DeliveryNote::where('amended_from_id', $note->id)->with('lines')->sole();

    expect($draft->number)->toBe('DN-2026-00001-1')
        ->and($draft->source_id)->toBe($this->order->id)
        ->and($draft->lines->pluck('qty')->all())->toBe(['120.0000', '60.0000']);
});

it('menolak dengan 403 setiap peran tanpa izin', function (string $permission, Closure $request) {
    $note = ($this->make)();
    [$type, $action] = explode('.', $permission);
    $roles = array_diff(array_keys(config('aramu_permissions.roles')), config("aramu_permissions.documents.{$type}.{$action}"));

    foreach ($roles as $role) {
        $request(($this->as)($role), $note, $this->order)->assertForbidden();
    }
})->with([
    'lihat' => ['delivery_note.view', fn ($test, $note) => $test->get("/sales/delivery-notes/{$note->id}")],
    'buat dari SO' => ['delivery_note.create', fn ($test, $note, $order) => $test->post("/sales/sales-orders/{$order->id}/delivery-notes")],
    'ubah' => ['delivery_note.create', fn ($test, $note) => $test->put("/sales/delivery-notes/{$note->id}", [])],
    'finalkan' => ['delivery_note.submit', fn ($test, $note) => $test->post("/sales/delivery-notes/{$note->id}/submit")],
    'batalkan' => ['delivery_note.cancel', fn ($test, $note) => $test->post("/sales/delivery-notes/{$note->id}/cancel")],
]);

it('menampilkan bets hasil FEFO di detail dan alur SO ke Surat Jalan', function () {
    $note = ($this->make)();
    ($this->submit)($note);

    ($this->as)('penjualan')->get("/sales/delivery-notes/{$note->id}")->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('documents/Show')
            ->where('document.lines.rows.0.batch', 'WJR-260910-A')
            ->where('document.lines.rows.1.batch', 'WJR-261015-B')
            ->where('document.totals.0.amount', 2134800)
            ->where('flow.0.no', 'SO-2026-00001')
            ->where('flow.1.current', true));

    ($this->as)('penjualan')->get("/sales/sales-orders/{$this->order->id}")
        ->assertInertia(fn (Assert $page) => $page->where('document.fields.3', ['label' => 'Status kirim', 'value' => 'Selesai', 'kind' => 'strong']));
});
