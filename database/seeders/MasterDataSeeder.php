<?php

namespace Database\Seeders;

use App\Modules\Accounting\Enums\AccountType;
use App\Modules\Accounting\Models\Account;
use App\Modules\Inventory\Enums\BatchStatus;
use App\Modules\Inventory\Enums\ItemType;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Item;
use App\Modules\Inventory\Models\Uom;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Purchasing\Models\Supplier;
use App\Modules\Sales\Models\Customer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Data master simulasi. Dari katalog publik ARAMU hanya nama varian, lini, kemasan,
 * dan masa simpan. Pihak, harga, dan bets adalah contoh.
 */
class MasterDataSeeder extends Seeder
{
    private const UOMS = ['kg' => 'Kilogram', 'pcs' => 'Pieces', 'box' => 'Box', 'botol' => 'Botol', 'jar' => 'Jar'];

    private const WAREHOUSES = ['WH-RM' => 'Gudang Bahan', 'WH-FG' => 'Gudang Barang Jadi'];

    private const ACCOUNTS = [
        '1101' => 'Kas',
        '1102' => 'Bank',
        '1201' => 'Piutang Usaha',
        '1301' => 'Persediaan Bahan Baku dan Kemasan',
        '1302' => 'Persediaan Barang Jadi',
        '1401' => 'PPN Masukan',
        '2101' => 'Hutang Usaha',
        '2102' => 'Barang Diterima Belum Ditagih',
        '2201' => 'PPN Keluaran',
        '3101' => 'Modal',
        '4101' => 'Penjualan',
        '5101' => 'Harga Pokok Penjualan',
        '5201' => 'Selisih Persediaan',
    ];

    /** Digit pertama kode akun menentukan tipenya. */
    private const ACCOUNT_TYPES = [
        '1' => AccountType::Asset,
        '2' => AccountType::Liability,
        '3' => AccountType::Equity,
        '4' => AccountType::Income,
        '5' => AccountType::Expense,
    ];

    private const MATERIALS = [
        'RM-JAHE' => ['Jahe merah', 'kg', ItemType::RawMaterial],
        'RM-SERAI' => ['Serai', 'kg', ItemType::RawMaterial],
        'RM-KUNYIT' => ['Kunyit', 'kg', ItemType::RawMaterial],
        'RM-LEMON' => ['Lemon', 'kg', ItemType::RawMaterial],
        'RM-GULA' => ['Gula kelapa', 'kg', ItemType::RawMaterial],
        'PK-SACH' => ['Sachet 100 ml', 'pcs', ItemType::Packaging],
        'PK-BOX5' => ['Kotak isi 5 sachet', 'pcs', ItemType::Packaging],
    ];

    private const LINES = [
        'RTD' => ['label' => 'RTD', 'size' => '5x100 ml', 'uom' => 'box', 'months' => 12, 'price' => '25000',
            'variants' => ['Kunyit Asam', 'Empon-Empon', 'Temulawak', 'Bandrek', 'Rosella Sereh', 'Sereh Lemon', 'Wedang Jahe']],
        'BRW' => ['label' => 'Brew', 'size' => '250 ml', 'uom' => 'botol', 'months' => 24, 'price' => '55000',
            'variants' => ['Sereh Lemon', 'Wedang Jahe', 'Empon-Empon', 'Temulawak', 'Rosella Sereh', 'Kunyit Asam', 'Bandrek']],
        'TSN' => ['label' => 'Tisane', 'size' => '20 bags', 'uom' => 'box', 'months' => 36, 'price' => '40000',
            'variants' => ['Teh', 'Kunyit Asam', 'Bandrek', 'Rosella Sereh', 'Wedang Jahe', 'Empon-Empon']],
        'TRV' => ['label' => 'Travel Size', 'size' => '10x20 ml', 'uom' => 'box', 'months' => 24, 'price' => '30000',
            'variants' => ['Kunyit Asam', 'Rosella Sereh', 'Empon-Empon', 'Bandrek', 'Sereh Lemon', 'Temulawak', 'Jus Bawang', 'Wedang Jahe']],
        'PST' => ['label' => 'Pasta', 'size' => '150 g', 'uom' => 'jar', 'months' => 36, 'price' => '60000',
            'variants' => ['Empon-Empon', 'Bandrek', 'Rosella Sereh', 'Wedang Jahe', 'Temulawak', 'Kunyit Asam', 'Sereh Lemon']],
    ];

    /** Kode varian dipakai di kode item, misalnya FG-RTD-WJ. */
    private const VARIANT_CODES = [
        'Kunyit Asam' => 'KA',
        'Empon-Empon' => 'EE',
        'Temulawak' => 'TL',
        'Bandrek' => 'BD',
        'Rosella Sereh' => 'RS',
        'Sereh Lemon' => 'SL',
        'Wedang Jahe' => 'WJ',
        'Teh' => 'TH',
        'Jus Bawang' => 'JB',
    ];

    /** [item, bets, kedaluwarsa] */
    private const BATCHES = [
        ['RM-JAHE', 'RM-JM-2610-01', '2027-04-10'],
        ['RM-SERAI', 'RM-SR-2610-01', '2027-01-08'],
        ['RM-LEMON', 'RM-LM-2611-01', '2026-12-20'],
        ['RM-GULA', 'RM-GK-2609-01', '2027-09-01'],
        ['PK-SACH', 'PK-SC-2609-01', null],
        ['PK-BOX5', 'PK-BX-2609-01', null],
        ['FG-RTD-WJ', 'WJR-260910-A', '2027-09-10'],
        ['FG-RTD-WJ', 'WJR-261015-B', '2027-10-15'],
        ['FG-BRW-SL', 'SLB-260912-A', '2028-09-12'],
        ['FG-PST-EE', 'EEP-260805-A', '2029-08-05'],
        ['FG-TSN-RS', 'RST-260801-A', '2029-08-01'],
    ];

    private const SUPPLIERS = [
        'SUP-001' => ['CV Tani Rempah Sumut', 'Kab. Karo'],
        'SUP-002' => ['PT Kemasan Sumatra', 'Medan'],
        'SUP-003' => ['UD Gula Aren Nusantara', 'Deli Serdang'],
    ];

    private const CUSTOMERS = [
        'CUS-001' => ['Distributor Sumut Jaya', 'Medan'],
        'CUS-002' => ['Koperasi Karyawan Mandiri', 'Binjai'],
        'CUS-003' => ['Toko Herbal Sehat Medan', 'Medan'],
    ];

    public function run(): void
    {
        $uoms = collect(self::UOMS)->map(fn ($name, $code) => Uom::create(['code' => $code, 'name' => $name])->id);
        $warehouses = collect(self::WAREHOUSES)->map(fn ($name, $code) => Warehouse::create(['code' => $code, 'name' => $name])->id);

        foreach (self::ACCOUNTS as $code => $name) {
            Account::create(['code' => $code, 'name' => $name, 'account_type' => self::ACCOUNT_TYPES[((string) $code)[0]]]);
        }

        foreach (self::MATERIALS as $code => [$name, $uom, $type]) {
            Item::create([
                'code' => $code,
                'name' => $name,
                'item_type' => $type,
                'uom_id' => $uoms[$uom],
                'default_warehouse_id' => $warehouses['WH-RM'],
            ]);
        }

        foreach (self::LINES as $line => $spec) {
            foreach ($spec['variants'] as $variant) {
                Item::create([
                    'code' => "FG-{$line}-".self::VARIANT_CODES[$variant],
                    'name' => "{$variant} {$spec['label']} {$spec['size']}",
                    'item_type' => ItemType::FinishedGood,
                    'uom_id' => $uoms[$spec['uom']],
                    'default_warehouse_id' => $warehouses['WH-FG'],
                    'product_line' => $line,
                    'shelf_life_months' => $spec['months'],
                    'selling_price' => $spec['price'],
                ]);
            }
        }

        $items = Item::all()->keyBy('code');
        foreach (self::BATCHES as [$itemCode, $code, $expiry]) {
            $months = $items[$itemCode]->shelf_life_months;
            Batch::create([
                'code' => $code,
                'item_id' => $items[$itemCode]->id,
                'manufacture_date' => $months && $expiry ? Carbon::parse($expiry)->subMonths($months) : null,
                'expiry_date' => $expiry,
                'status' => BatchStatus::Available,
            ]);
        }

        foreach (self::SUPPLIERS as $code => [$name, $address]) {
            Supplier::create(['code' => $code, 'name' => $name, 'address' => $address]);
        }

        foreach (self::CUSTOMERS as $code => [$name, $address]) {
            Customer::create(['code' => $code, 'name' => $name, 'address' => $address]);
        }
    }
}
