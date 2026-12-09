<?php

use App\Modules\Accounting\Enums\AccountType;
use App\Modules\Accounting\Models\Account;
use App\Modules\Inventory\Enums\BatchStatus;
use App\Modules\Inventory\Enums\ItemType;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Item;
use App\Modules\Purchasing\Models\Supplier;
use App\Modules\Sales\Models\Customer;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Database\UniqueConstraintViolationException;

beforeEach(fn () => $this->seed(MasterDataSeeder::class));

it('memuat 35 varian barang jadi dalam 5 lini', function () {
    $finished = Item::where('item_type', ItemType::FinishedGood)->get();

    expect($finished)->toHaveCount(35)
        ->and($finished->countBy('product_line')->all())->toBe(['RTD' => 7, 'BRW' => 7, 'TSN' => 6, 'TRV' => 8, 'PST' => 7])
        ->and($finished->every(fn (Item $item) => $item->shelf_life_months && $item->selling_price))->toBeTrue();
});

it('memakai kode item yang sama dengan dokumen prototipe', function () {
    $item = Item::where('code', 'FG-RTD-WJ')->firstOrFail();

    expect($item->name)->toBe('Wedang Jahe RTD 5x100 ml')
        ->and($item->uom->code)->toBe('box')
        ->and($item->defaultWarehouse->name)->toBe('Gudang Barang Jadi')
        ->and($item->batches->pluck('code')->all())->toBe(['WJR-260910-A', 'WJR-261015-B']);
});

it('menghitung tanggal produksi bets dari masa simpan lini', function () {
    $batch = Batch::where('code', 'SLB-260912-A')->firstOrFail();

    expect($batch->status)->toBe(BatchStatus::Available)
        ->and($batch->manufacture_date->toDateString())->toBe('2026-09-12')
        ->and(Batch::where('code', 'PK-SC-2609-01')->value('expiry_date'))->toBeNull();
});

it('menentukan tipe akun dari digit pertama kode', function () {
    expect(Account::where('code', '1101')->value('account_type'))->toBe(AccountType::Asset)
        ->and(Account::where('code', '2201')->firstOrFail()->account_type)->toBe(AccountType::Liability)
        ->and(Account::where('code', '5101')->firstOrFail()->account_type->isDebitNormal())->toBeTrue();
});

it('memuat pemasok dan pelanggan simulasi', function () {
    expect(Supplier::count())->toBe(3)->and(Customer::count())->toBe(3);
});

it('menolak kode item ganda', function () {
    $item = Item::firstOrFail();

    Item::create($item->only(['code', 'name', 'item_type', 'uom_id', 'default_warehouse_id']));
})->throws(UniqueConstraintViolationException::class);
