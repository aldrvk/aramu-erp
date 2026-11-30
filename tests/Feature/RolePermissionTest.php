<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->users = [];
    foreach (array_keys(config('aramu_permissions.roles')) as $role) {
        $user = User::factory()->create();
        $user->assignRole($role);
        $this->users[$role] = $user;
    }
});

it('mengikuti matriks izin dokumen di config', function () {
    foreach (config('aramu_permissions.documents') as $doc => $def) {
        foreach (config('aramu_permissions.actions') as $action) {
            foreach ($this->users as $role => $user) {
                expect($user->can("{$doc}.{$action}"))
                    ->toBe(in_array($role, $def[$action], true), "{$role} -> {$doc}.{$action}");
            }
        }
    }
});

it('hanya manajer yang boleh membatalkan dokumen final', function () {
    foreach (array_keys(config('aramu_permissions.documents')) as $doc) {
        foreach ($this->users as $role => $user) {
            expect($user->can("{$doc}.cancel"))->toBe($role === 'manajer', "{$role} -> {$doc}.cancel");
        }
    }
});

it('admin tidak membuat, memfinalkan, atau membatalkan transaksi', function () {
    foreach (array_keys(config('aramu_permissions.documents')) as $doc) {
        foreach (['create', 'submit', 'cancel'] as $action) {
            expect($this->users['admin']->can("{$doc}.{$action}"))->toBeFalse("admin -> {$doc}.{$action}");
        }
    }
});

it('memisahkan pembuat dan penyetuju untuk PO, BoM, dan penyesuaian stok', function () {
    foreach (['purchase_order', 'bom', 'stock_adjustment'] as $doc) {
        $def = config("aramu_permissions.documents.{$doc}");
        expect(array_intersect($def['create'], $def['submit']))->toBeEmpty("{$doc}: pembuat sama dengan penyetuju");
    }
});

it('menolak penjualan membuka tagihan pemasok', function () {
    expect($this->users['penjualan']->can('purchase_invoice.view'))->toBeFalse();
});
