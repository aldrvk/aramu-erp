<?php

use App\Models\User;
use App\Prototype\Simulation;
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

it('membuka setiap dokumen simulasi untuk manajer', function () use ($asRole) {
    foreach ((new Simulation)->documents() as $doc) {
        $asRole('manajer')->get("/documents/{$doc['type']}/{$doc['no']}")
            ->assertInertia(fn (Assert $page) => $page->component('documents/Show')->where('document.no', $doc['no']));
    }
});

it('menolak dengan 403 saat peran membuka dokumen di luar izinnya', function () use ($asRole) {
    $asRole('penjualan')->get('/documents/purchase_invoice')->assertForbidden();
    $asRole('penjualan')->get('/ledger')->assertForbidden();
});

it('menolak aksi dokumen tanpa izin walaupun tombolnya dipaksa', function () use ($asRole) {
    $asRole('gudang')->post('/documents/sales_order/SO-2026-00032/submit')->assertForbidden();
    $asRole('admin')->post('/documents/purchase_order')->assertForbidden();
});

it('menjelaskan simulasi aksi untuk peran yang berwenang', function () use ($asRole) {
    $asRole('penjualan')->from('/documents/sales_order/SO-2026-00032')
        ->post('/documents/sales_order/SO-2026-00032/submit')
        ->assertRedirect('/documents/sales_order/SO-2026-00032')
        ->assertInertiaFlash('toast.kind', 'info');
});

it('menolak aksi yang tidak berlaku untuk status dokumen', function () use ($asRole) {
    $asRole('penjualan')->post('/documents/sales_order/SO-2026-00030/submit')->assertConflict();
});

it('mengunci tombol sesuai izin, bukan menyembunyikannya', function () use ($asRole) {
    $asRole('pengadaan')->get('/documents/purchase_order/PO-2026-00015')
        ->assertInertia(fn (Assert $page) => $page
            ->where('actions.1.key', 'submit')
            ->where('actions.1.permission', 'purchase_order.submit')
            ->where('actions.1.lockedHint', 'Butuh peran Manajer'));
});

it('menampilkan halaman galat yang menjelaskan penolakan dalam bahasa bisnis', function () use ($asRole) {
    $asRole('penjualan')->get('/ledger')
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Error')
            ->where('status', 403)
            ->where('reason', 'Anda tidak memiliki akses untuk membuka Buku Besar & Laporan. Peran yang berwenang: Manajer, Keuangan.'));

    $asRole('manajer')->get('/documents/sales_order/SO-0000')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 404));
});
