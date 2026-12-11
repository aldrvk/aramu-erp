<?php

use App\Kernel\Enums\DocStatus;
use App\Models\User;
use App\Modules\Inventory\Models\Item;
use App\Modules\Purchasing\Models\PurchaseOrder;
use App\Modules\Purchasing\Models\Supplier;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, DemoUserSeeder::class, MasterDataSeeder::class]);

    $this->as = fn (string $role) => $this->actingAs(User::where('email', "demo.{$role}@aramu.test")->firstOrFail());
    $this->payload = fn (array $lines = [['RM-KUNYIT', '80', '15000'], ['RM-LEMON', '40', '25000']]) => [
        'supplier_id' => Supplier::where('code', 'SUP-001')->value('id'),
        'posting_date' => '2026-12-11',
        'lines' => array_map(fn ($l) => ['item_id' => Item::where('code', $l[0])->value('id'), 'qty' => $l[1], 'rate' => $l[2]], $lines),
    ];
    $this->draft = function () {
        ($this->as)('pengadaan')->post('/purchasing/purchase-orders', ($this->payload)());

        return PurchaseOrder::latest('id')->firstOrFail();
    };
    $this->submitted = function () {
        $order = ($this->draft)();
        ($this->as)('manajer')->post("/purchasing/purchase-orders/{$order->id}/submit");

        return $order->fresh();
    };
});

it('membuat draf dengan nomor seri dan subtotal yang dihitung server', function () {
    ($this->as)('pengadaan')->post('/purchasing/purchase-orders', ($this->payload)())
        ->assertRedirect()
        ->assertInertiaFlash('toast.kind', 'success');

    $order = PurchaseOrder::with('lines')->sole();

    expect($order->number)->toBe('PO-2026-00001')
        ->and($order->status)->toBe(DocStatus::Draft)
        ->and($order->subtotal)->toBe('2200000.00')
        ->and($order->lines)->toHaveCount(2);
});

it('mengubah draf dan mengganti seluruh barisnya', function () {
    $order = ($this->draft)();

    ($this->as)('pengadaan')->put("/purchasing/purchase-orders/{$order->id}", ($this->payload)([['PK-SACH', '1000', '350']]))
        ->assertRedirect("/purchasing/purchase-orders/{$order->id}");

    expect($order->fresh()->subtotal)->toBe('350000.00')
        ->and($order->lines()->count())->toBe(1);
});

it('disetujui Manajer tanpa menulis ledger', function () {
    $order = ($this->draft)();

    ($this->as)('pengadaan')->post("/purchasing/purchase-orders/{$order->id}/submit")->assertForbidden();
    ($this->as)('manajer')->post("/purchasing/purchase-orders/{$order->id}/submit")->assertRedirect();

    expect($order->fresh()->status)->toBe(DocStatus::Submitted)
        ->and($order->fresh()->submitted_by)->toBe(User::where('email', 'demo.manajer@aramu.test')->value('id'))
        ->and(DB::table('gl_entries')->count())->toBe(0)
        ->and(DB::table('stock_ledger_entries')->count())->toBe(0);
});

it('menolak dengan 403 setiap peran tanpa izin', function (string $permission, Closure $request) {
    $order = ($this->draft)();
    [$type, $action] = explode('.', $permission);
    $roles = array_diff(array_keys(config('aramu_permissions.roles')), config("aramu_permissions.documents.{$type}.{$action}"));

    foreach ($roles as $role) {
        $request(($this->as)($role), $order)->assertForbidden();
    }
})->with([
    'lihat' => ['purchase_order.view', fn ($test, $order) => $test->get("/purchasing/purchase-orders/{$order->id}")],
    'buat' => ['purchase_order.create', fn ($test) => $test->get('/purchasing/purchase-orders/create')],
    'ubah' => ['purchase_order.create', fn ($test, $order) => $test->put("/purchasing/purchase-orders/{$order->id}", [])],
    'finalkan' => ['purchase_order.submit', fn ($test, $order) => $test->post("/purchasing/purchase-orders/{$order->id}/submit")],
    'batalkan' => ['purchase_order.cancel', fn ($test, $order) => $test->post("/purchasing/purchase-orders/{$order->id}/cancel")],
]);

it('menolak mengubah atau memfinalkan ulang PO yang sudah final', function () {
    $order = ($this->submitted)();

    ($this->as)('manajer')->from("/purchasing/purchase-orders/{$order->id}")
        ->post("/purchasing/purchase-orders/{$order->id}/submit")
        ->assertRedirect("/purchasing/purchase-orders/{$order->id}")
        ->assertInertiaFlash('toast.kind', 'error');

    ($this->as)('pengadaan')->put("/purchasing/purchase-orders/{$order->id}", ($this->payload)([['PK-SACH', '1', '1']]))->assertRedirect();
    ($this->as)('pengadaan')->get("/purchasing/purchase-orders/{$order->id}/edit")->assertConflict();

    expect($order->fresh()->subtotal)->toBe('2200000.00');
});

it('membatalkan oleh Manajer lalu amend membuat draf -1 dengan baris tersalin', function () {
    $order = ($this->submitted)();

    ($this->as)('manajer')->post("/purchasing/purchase-orders/{$order->id}/cancel")->assertRedirect();
    ($this->as)('pengadaan')->post("/purchasing/purchase-orders/{$order->id}/amend")->assertRedirect();

    $draft = PurchaseOrder::where('amended_from_id', $order->id)->with('lines')->sole();

    expect($order->fresh()->status)->toBe(DocStatus::Cancelled)
        ->and($draft->number)->toBe('PO-2026-00001-1')
        ->and($draft->status)->toBe(DocStatus::Draft)
        ->and($draft->lines)->toHaveCount(2)
        ->and($draft->subtotal)->toBe('2200000.00');
});

it('menolak barang jadi, harga nol, dan baris kosong', function () {
    ($this->as)('pengadaan')->post('/purchasing/purchase-orders', ($this->payload)([['FG-RTD-WJ', '10', '0']]))
        ->assertSessionHasErrors(['lines.0.item_id', 'lines.0.rate']);

    ($this->as)('pengadaan')->post('/purchasing/purchase-orders', ['lines' => []] + ($this->payload)())
        ->assertSessionHasErrors('lines');

    expect(PurchaseOrder::count())->toBe(0);
});

it('menampilkan detail dengan PPN Masukan dan tombol yang terkunci sesuai peran', function () {
    $order = ($this->draft)();

    ($this->as)('gudang')->get("/purchasing/purchase-orders/{$order->id}")->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('documents/Show')
            ->where('document.no', 'PO-2026-00001')
            ->where('document.totals.1.amount', 242000)
            ->where('document.totals.2.amount', 2442000)
            ->where('actions.1.key', 'submit')
            ->where('actions.1.lockedHint', 'Butuh peran Manajer')
            ->where('actions', fn ($actions) => collect($actions)->doesntContain('key', 'next'))
            ->where('impact.journal', []));
});

it('menampilkan daftar dari database dan badge menunggu persetujuan untuk Manajer', function () {
    ($this->draft)();

    ($this->as)('manajer')->get('/purchasing/purchase-orders')->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('documents/Index')
            ->where('createUrl', '/purchasing/purchase-orders/create')
            ->where('documents.0.no', 'PO-2026-00001')
            ->where('navigation', fn ($groups) => collect($groups)->flatMap(fn ($g) => $g['items'])
                ->contains(fn ($item) => $item['key'] === 'purchase_order' && $item['href'] === '/purchasing/purchase-orders' && $item['badge'] === 1)));
});
