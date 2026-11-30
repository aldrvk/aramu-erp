<?php

use App\Kernel\PermissionMatrix;
use App\Prototype\Simulation;
use Inertia\Testing\AssertableInertia as Assert;

$asRole = fn (string $role) => test()->withSession(['demo_role' => $role]);

it('mengarahkan pengunjung tanpa peran ke halaman pilih peran', function () {
    $this->get('/')->assertRedirect('/login');
});

it('menampilkan satu kartu untuk setiap peran', function () {
    $this->get('/login')->assertInertia(fn (Assert $page) => $page
        ->component('auth/ChooseRole')
        ->has('roles', count(config('aramu_permissions.roles'))));
});

it('menyimpan peran yang dipilih lalu membuka beranda', function () {
    $this->post('/login', ['role' => 'keuangan'])->assertRedirect('/');
    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->component('Home')
        ->where('auth.user.user', 'demo.keuangan')
        ->where('auth.permissions', PermissionMatrix::for('keuangan')));
});

it('menolak peran yang tidak ada di config', function () {
    $this->post('/login', ['role' => 'direktur'])->assertSessionHasErrors('role');
});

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
        ->assertInertiaFlash('notice');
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

it('menampilkan halaman galat yang menjelaskan penolakan, bukan HTML mentah', function () use ($asRole) {
    $asRole('penjualan')->get('/ledger')
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 403)->where('reason', 'Ditolak: peran ini tidak punya izin ledger_report.view.'));

    $asRole('manajer')->get('/documents/sales_order/SO-0000')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 404));
});
