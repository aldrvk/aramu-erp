<?php

use App\Models\User;
use App\Modules\Inventory\Enums\ItemType;
use App\Modules\Inventory\Models\Item;
use App\Modules\Inventory\Models\Uom;
use App\Modules\Inventory\Models\Warehouse;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\PurchaseOrderSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SalesOrderSeeder;

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, DemoUserSeeder::class, MasterDataSeeder::class, PurchaseOrderSeeder::class, SalesOrderSeeder::class]);
    $this->as = fn (string $role) => $this->actingAs(User::where('email', "demo.{$role}@aramu.test")->firstOrFail());
});

it('mengizinkan Admin menambah, mengganti peran, dan menonaktifkan pengguna selain diri sendiri', function () {
    $admin = User::where('email', 'demo.admin@aramu.test')->firstOrFail();

    ($this->as)('admin')->post('/access/users', [
        'name' => 'Staf Baru',
        'email' => 'baru@aramu.test',
        'password' => 'password123',
        'role' => 'penjualan',
    ])->assertRedirect('/access');

    $newUser = User::where('email', 'baru@aramu.test')->firstOrFail();
    expect($newUser->hasRole('penjualan'))->toBeTrue();

    ($this->as)('admin')->put("/access/users/{$newUser->id}", [
        'role' => 'gudang',
        'is_active' => false,
    ])->assertRedirect('/access');

    expect($newUser->fresh()->hasRole('gudang'))->toBeTrue()
        ->and($newUser->fresh()->is_active)->toBeFalse();

    // Admin tidak boleh menonaktifkan akunnya sendiri.
    ($this->as)('admin')->put("/access/users/{$admin->id}", [
        'role' => 'admin',
        'is_active' => false,
    ])->assertInertiaFlash('toast.kind', 'error');

    expect($admin->fresh()->is_active)->toBeTrue();
});

it('menolak non-Admin mengelola pengguna atau master item dengan 403', function () {
    $other = User::where('email', 'demo.penjualan@aramu.test')->firstOrFail();
    $item = Item::firstOrFail();

    ($this->as)('manajer')->post('/access/users', [])->assertForbidden();
    ($this->as)('manajer')->put("/access/users/{$other->id}", [])->assertForbidden();
    ($this->as)('penjualan')->post('/items', [])->assertForbidden();
    ($this->as)('penjualan')->put("/items/{$item->id}", [])->assertForbidden();
});

it('mengizinkan Admin menambah dan menonaktifkan item master', function () {
    $uom = Uom::firstOrFail();
    $warehouse = Warehouse::firstOrFail();

    ($this->as)('admin')->post('/items', [
        'code' => 'FG-TEST-01',
        'name' => 'Varian Uji Baru',
        'item_type' => ItemType::FinishedGood->value,
        'uom_id' => $uom->id,
        'default_warehouse_id' => $warehouse->id,
        'product_line' => 'Brew',
        'shelf_life_months' => 24,
        'selling_price' => 50000,
    ])->assertRedirect('/items');

    $item = Item::where('code', 'FG-TEST-01')->firstOrFail();
    expect($item->is_active)->toBeTrue();

    ($this->as)('admin')->put("/items/{$item->id}", [
        'name' => 'Varian Uji Baru Revisi',
        'selling_price' => 55000,
        'is_active' => false,
    ])->assertRedirect('/items');

    expect($item->fresh()->is_active)->toBeFalse()
        ->and($item->fresh()->name)->toBe('Varian Uji Baru Revisi');
});

it('menyaring hasil pencarian dokumen berdasarkan izin view pengguna', function () {
    $managerRes = ($this->as)('manajer')->getJson('/search?q=PO-2026')->assertOk();
    expect(collect($managerRes->json('results'))->pluck('no')->all())->toContain('PO-2026-00001');

    // Staf Penjualan tidak punya izin purchase_order.view.
    $salesRes = ($this->as)('penjualan')->getJson('/search?q=PO-2026')->assertOk();
    expect($salesRes->json('results'))->toBe([]);
});
