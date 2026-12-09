<?php

namespace Database\Seeders;

use App\Kernel\GeneralLedger\GeneralLedger;
use App\Kernel\StockLedger\StockLedger;
use App\Kernel\Voucher;
use App\Modules\Inventory\Enums\ItemType;
use App\Modules\Inventory\Models\Batch;
use Illuminate\Database\Seeder;

/**
 * Saldo awal simulasi, ditulis lewat ledger supaya laporan langsung membaca angka yang sama.
 * Lawan semua saldo awal adalah Modal.
 */
class OpeningBalanceSeeder extends Seeder
{
    /** bets => [qty, biaya per satuan] */
    private const STOCK = [
        'RM-JM-2610-01' => ['20', '28000'],
        'RM-SR-2610-01' => ['15', '12000'],
        'RM-LM-2611-01' => ['12', '25000'],
        'RM-GK-2609-01' => ['10', '32000'],
        'PK-SC-2609-01' => ['6000', '350'],
        'PK-BX-2609-01' => ['1200', '1200'],
        'WJR-260910-A' => ['40', '7090'],
        'WJR-261015-B' => ['300', '7090'],
        'SLB-260912-A' => ['150', '21400'],
        'EEP-260805-A' => ['80', '24500'],
        'RST-260801-A' => ['250', '17000'],
    ];

    private const CASH = ['1101' => '2000000', '1102' => '50000000'];

    public function run(StockLedger $stock, GeneralLedger $ledger): void
    {
        $voucher = new Voucher('opening', 'OPEN-2026', '2026-11-01');
        $inventory = ['1301' => '0', '1302' => '0'];

        $batches = Batch::with('item.defaultWarehouse')->whereIn('code', array_keys(self::STOCK))->get();
        foreach ($batches as $batch) {
            [$qty, $rate] = self::STOCK[$batch->code];
            $stock->receive($voucher, $batch, $batch->item->defaultWarehouse, $qty, $rate);

            $account = $batch->item->item_type === ItemType::FinishedGood ? '1302' : '1301';
            $inventory[$account] = bcadd($inventory[$account], bcmul($qty, $rate, 2), 2);
        }

        $debits = $inventory + self::CASH;
        $lines = array_map(fn ($code, $amount) => [(string) $code, $amount, 0], array_keys($debits), $debits);
        $lines[] = ['3101', 0, array_reduce($debits, fn ($sum, $amount) => bcadd($sum, $amount, 2), '0')];

        $ledger->post($voucher, $lines);
    }
}
