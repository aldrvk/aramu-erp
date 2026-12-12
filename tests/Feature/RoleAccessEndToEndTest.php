<?php

use App\Models\User;
use App\Modules\Accounting\Actions\BuildLedgerReport;
use App\Modules\Inventory\Actions\BuildStockReport;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->as = fn (string $role) => $this->actingAs(User::where('email', "demo.{$role}@aramu.test")->firstOrFail());
});

it('membuka semua menu navigasi dan menolak dokumen serta halaman di luar izin untuk 8 peran demo', function () {
    $roles = array_keys(config('aramu_permissions.roles'));
    $pageUrls = [
        'stock_report' => '/stock',
        'ledger_report' => '/ledger',
        'master_data' => '/items',
        'users' => '/access',
    ];

    foreach ($roles as $role) {
        $nav = ($this->as)($role)->get('/')->assertOk()->inertiaProps('navigation');
        foreach ($nav as $group) {
            foreach ($group['items'] as $item) {
                ($this->as)($role)->get($item['href'])->assertOk();
            }
        }

        foreach (config('aramu_permissions.documents') as $type => $meta) {
            $url = route("{$type}.index", [], false);
            $expected = in_array($role, $meta['view'], true) ? 200 : 403;
            ($this->as)($role)->get($url)->assertStatus($expected);
        }

        foreach (config('aramu_permissions.pages') as $page => $meta) {
            $expected = in_array($role, $meta['view'], true) ? 200 : 403;
            ($this->as)($role)->get($pageUrls[$page])->assertStatus($expected);
        }
    }
});

it('menjaga neraca saldo seimbang dan laporan stok terisi setelah skenario demo penuh', function () {
    $ledger = app(BuildLedgerReport::class)->handle();
    expect($ledger['totals']['balanced'])->toBeTrue()
        ->and($ledger['totals']['debit'])->toBeGreaterThan(0);

    $stock = app(BuildStockReport::class)->handle();
    expect(count($stock['batches']))->toBeGreaterThan(0);
});
