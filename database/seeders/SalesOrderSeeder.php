<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Inventory\Models\Item;
use App\Modules\Sales\Actions\CreateSalesOrder;
use App\Modules\Sales\Actions\SubmitSalesOrder;
use App\Modules\Sales\Models\Customer;
use Illuminate\Database\Seeder;

/**
 * Pesanan simulasi, dibuat lewat Action yang sama dengan aplikasi.
 */
class SalesOrderSeeder extends Seeder
{
    /** [tanggal, kode pelanggan, final?, [[kode item, qty, harga]]] */
    private const ORDERS = [
        ['2026-11-10', 'CUS-003', true, [['FG-TSN-RS', 100, 40000]]],
        ['2026-11-19', 'CUS-001', true, [['FG-RTD-WJ', 120, 25000], ['FG-BRW-SL', 60, 55000]]],
        ['2026-11-22', 'CUS-002', false, [['FG-PST-EE', 40, 60000]]],
    ];

    public function run(CreateSalesOrder $create, SubmitSalesOrder $submit): void
    {
        $user = User::where('email', 'demo.penjualan@aramu.test')->firstOrFail();
        $customers = Customer::pluck('id', 'code');
        $items = Item::pluck('id', 'code');

        foreach (self::ORDERS as [$date, $customer, $final, $lines]) {
            $order = $create->handle([
                'customer_id' => $customers[$customer],
                'posting_date' => $date,
                'lines' => array_map(fn ($line) => ['item_id' => $items[$line[0]], 'qty' => $line[1], 'rate' => $line[2]], $lines),
            ], $user);

            if ($final) {
                $submit->handle($order, $user);
            }
        }
    }
}
