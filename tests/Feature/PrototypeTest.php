<?php

use App\Models\User;
use App\Prototype\Screens;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, DemoUserSeeder::class]);
});

$asRole = fn (string $role) => test()->actingAs(User::where('email', "demo.{$role}@aramu.test")->firstOrFail());

it('membuka setiap menu yang terlihat untuk setiap peran', function () use ($asRole) {
    foreach (array_keys(config('aramu_permissions.roles')) as $role) {
        $nav = $asRole($role)->get('/')->assertOk()->inertiaProps('navigation');

        foreach ($nav as $group) {
            foreach ($group['items'] as $item) {
                $asRole($role)->get($item['href'])->assertOk();
            }
        }
    }
});

it('telah memindahkan seluruh 13 jenis dokumen ke modul nyata', function () {
    expect(Screens::prototypeTypes())->toBe([]);
});

it('menolak dengan 403 saat peran membuka dokumen atau laporan di luar izinnya', function () use ($asRole) {
    $asRole('penjualan')->get('/manufacturing/boms')->assertForbidden();
    $asRole('penjualan')->get('/purchasing/purchase-invoices')->assertForbidden();
    $asRole('penjualan')->get('/ledger')->assertForbidden();
    $asRole('gudang')->post('/manufacturing/boms')->assertForbidden();
    $asRole('admin')->post('/manufacturing/boms')->assertForbidden();
});

it('menampilkan halaman galat yang menjelaskan penolakan dalam bahasa bisnis', function () use ($asRole) {
    $asRole('penjualan')->get('/ledger')
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Error')
            ->where('status', 403)
            ->where('reason', 'Anda tidak memiliki akses untuk membuka Buku Besar & Laporan. Peran yang berwenang: Manajer, Keuangan.'));

    $asRole('manajer')->get('/manufacturing/boms/999999')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 404));
});
