<?php

use App\Models\User;
use App\Modules\Inventory\Enums\BatchStatus;
use App\Modules\Inventory\Models\Batch;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\OpeningBalanceSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, DemoUserSeeder::class, MasterDataSeeder::class, OpeningBalanceSeeder::class]);
    Carbon::setTestNow('2026-12-09');
    $this->manager = User::where('email', 'demo.manajer@aramu.test')->firstOrFail();
});

it('menampilkan saldo bets dari ledger stok dengan urutan FEFO', function () {
    Batch::where('code', 'WJR-260910-A')->update(['status' => BatchStatus::Quarantine]);

    $batches = collect($this->actingAs($this->manager)->get('/stock')->assertOk()->inertiaProps('batches'))->keyBy('batch');

    expect($batches)->toHaveCount(11)
        ->and($batches['WJR-260910-A'])->toMatchArray(['qty' => 40.0, 'state' => 'quarantine', 'fefoRank' => null])
        ->and($batches['WJR-261015-B'])->toMatchArray(['qty' => 300.0, 'value' => 2127000.0, 'fefoRank' => 1])
        ->and($batches['RM-LM-2611-01'])->toMatchArray(['state' => 'expiring', 'daysLeft' => 11]);
});

it('menyusun neraca saldo dan neraca dari jurnal saldo awal', function () {
    $props = $this->actingAs($this->manager)->get('/ledger')->assertOk()->inertiaProps();
    $sheet = collect($props['balanceSheet'])->pluck('amount', 'label');

    expect($props['totals']['balanced'])->toBeTrue()
        ->and($props['trialBalance'][0])->toEqual(['code' => '1101', 'name' => 'Kas', 'debit' => 2000000, 'credit' => 0])
        ->and($sheet['Total aset'])->toEqual($sheet['Kewajiban + modal + laba'])
        ->and($sheet['Modal'])->toEqual($props['totals']['credit']);
});

it('menolak halaman laporan untuk peran tanpa izin', function () {
    $sales = User::where('email', 'demo.penjualan@aramu.test')->firstOrFail();

    $this->actingAs($sales)->get('/ledger')->assertForbidden();
});
