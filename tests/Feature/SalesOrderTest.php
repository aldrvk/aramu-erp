<?php

use App\Kernel\Enums\DocStatus;
use App\Models\User;
use App\Modules\Inventory\Models\Item;
use App\Modules\Sales\Models\Customer;
use App\Modules\Sales\Models\SalesOrder;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, DemoUserSeeder::class, MasterDataSeeder::class]);

    $this->as = fn (string $role) => $this->actingAs(User::where('email', "demo.{$role}@aramu.test")->firstOrFail());
    $this->payload = fn (array $lines = [['FG-RTD-WJ', '120', '25000'], ['FG-BRW-SL', '60', '55000']]) => [
        'customer_id' => Customer::where('code', 'CUS-001')->value('id'),
        'posting_date' => '2026-12-10',
        'lines' => array_map(fn ($l) => ['item_id' => Item::where('code', $l[0])->value('id'), 'qty' => $l[1], 'rate' => $l[2]], $lines),
    ];
    $this->draft = function () {
        ($this->as)('penjualan')->post('/sales/sales-orders', ($this->payload)());

        return SalesOrder::latest('id')->firstOrFail();
    };
    $this->submitted = function () {
        $order = ($this->draft)();
        ($this->as)('penjualan')->post("/sales/sales-orders/{$order->id}/submit");

        return $order->fresh();
    };
});

/** Peran tanpa izin tertentu, dibaca dari config supaya tes ikut berubah saat matriks izin berubah. */
function rolesWithout(string $permission): array
{
    [$type, $action] = explode('.', $permission);

    return array_values(array_diff(array_keys(config('aramu_permissions.roles')), config("aramu_permissions.documents.{$type}.{$action}")));
}

it('membuat draf dengan nomor seri dan subtotal yang dihitung server', function () {
    ($this->as)('penjualan')->post('/sales/sales-orders', ($this->payload)())
        ->assertRedirect()
        ->assertInertiaFlash('toast.kind', 'success');

    $order = SalesOrder::with('lines')->sole();

    expect($order->number)->toBe('SO-2026-00001')
        ->and($order->status)->toBe(DocStatus::Draft)
        ->and($order->subtotal)->toBe('6300000.00')
        ->and($order->lines)->toHaveCount(2);
});

it('mengubah draf dan mengganti seluruh barisnya', function () {
    $order = ($this->draft)();

    ($this->as)('penjualan')->put("/sales/sales-orders/{$order->id}", ($this->payload)([['FG-PST-EE', '10', '60000']]))
        ->assertRedirect("/sales/sales-orders/{$order->id}");

    expect($order->fresh()->subtotal)->toBe('600000.00')
        ->and($order->lines()->count())->toBe(1);
});

it('memfinalkan draf tanpa menulis ledger', function () {
    $order = ($this->submitted)();

    expect($order->status)->toBe(DocStatus::Submitted)
        ->and(DB::table('gl_entries')->count())->toBe(0)
        ->and(DB::table('stock_ledger_entries')->count())->toBe(0);
});

it('menolak dengan 403 setiap peran tanpa izin', function (string $permission, Closure $request) {
    $order = ($this->draft)();

    foreach (rolesWithout($permission) as $role) {
        $request(($this->as)($role), $order)->assertForbidden();
    }
})->with([
    'lihat' => ['sales_order.view', fn ($test, $order) => $test->get("/sales/sales-orders/{$order->id}")],
    'buat' => ['sales_order.create', fn ($test) => $test->get('/sales/sales-orders/create')],
    'ubah' => ['sales_order.create', fn ($test, $order) => $test->put("/sales/sales-orders/{$order->id}", [])],
    'finalkan' => ['sales_order.submit', fn ($test, $order) => $test->post("/sales/sales-orders/{$order->id}/submit")],
]);

it('menolak aksi yang tidak sesuai status dengan pesan di halaman yang sama', function () {
    $order = ($this->submitted)();

    ($this->as)('penjualan')->from("/sales/sales-orders/{$order->id}")
        ->post("/sales/sales-orders/{$order->id}/submit")
        ->assertRedirect("/sales/sales-orders/{$order->id}")
        ->assertInertiaFlash('toast.kind', 'error');

    ($this->as)('penjualan')->put("/sales/sales-orders/{$order->id}", ($this->payload)())->assertRedirect();
    ($this->as)('penjualan')->get("/sales/sales-orders/{$order->id}/edit")->assertConflict();

    expect($order->fresh()->subtotal)->toBe('6300000.00');
});

it('membatalkan oleh manajer lalu amend membuat draf -1 dengan baris tersalin', function () {
    $order = ($this->submitted)();

    ($this->as)('penjualan')->post("/sales/sales-orders/{$order->id}/cancel")->assertForbidden();
    ($this->as)('manajer')->post("/sales/sales-orders/{$order->id}/cancel")->assertRedirect();
    ($this->as)('penjualan')->post("/sales/sales-orders/{$order->id}/amend")->assertRedirect();

    $draft = SalesOrder::where('amended_from_id', $order->id)->with('lines')->sole();

    expect($order->fresh()->status)->toBe(DocStatus::Cancelled)
        ->and($draft->number)->toBe('SO-2026-00001-1')
        ->and($draft->status)->toBe(DocStatus::Draft)
        ->and($draft->lines)->toHaveCount(2)
        ->and($draft->subtotal)->toBe('6300000.00');
});

it('menolak barang bukan barang jadi, qty nol, dan baris kosong', function () {
    ($this->as)('penjualan')->post('/sales/sales-orders', ($this->payload)([['RM-JAHE', '0', '1000']]))
        ->assertSessionHasErrors(['lines.0.item_id', 'lines.0.qty']);

    ($this->as)('penjualan')->post('/sales/sales-orders', ['lines' => []] + ($this->payload)())
        ->assertSessionHasErrors('lines');

    expect(SalesOrder::count())->toBe(0);
});

it('menampilkan detail dengan total PPN dan tombol sesuai peran', function () {
    $order = ($this->draft)();

    ($this->as)('gudang')->get("/sales/sales-orders/{$order->id}")->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('documents/Show')
            ->where('document.no', 'SO-2026-00001')
            ->where('document.totals.2.amount', 6993000)
            ->where('actions.1.key', 'submit')
            ->where('actions.1.lockedHint', 'Butuh peran Penjualan')
            ->where('impact.journal', []));
});

it('menampilkan daftar dari database dan menu yang mengarah ke modul', function () {
    ($this->draft)();

    ($this->as)('penjualan')->get('/sales/sales-orders')->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('documents/Index')
            ->where('createUrl', '/sales/sales-orders/create')
            ->where('documents.0.no', 'SO-2026-00001')
            ->where('navigation', fn ($groups) => collect($groups)->flatMap(fn ($g) => $g['items'])
                ->contains(fn ($item) => $item['key'] === 'sales_order' && $item['href'] === '/sales/sales-orders' && $item['badge'] === 1)));
});
