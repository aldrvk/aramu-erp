<?php

namespace Database\Seeders;

use App\Kernel\Enums\DocStatus;
use App\Models\User;
use App\Modules\Inventory\Models\Item;
use App\Modules\Purchasing\Actions\CancelPurchaseOrder;
use App\Modules\Purchasing\Actions\CreatePurchaseOrder;
use App\Modules\Purchasing\Actions\SubmitPurchaseOrder;
use App\Modules\Purchasing\Models\Supplier;
use Illuminate\Database\Seeder;

/**
 * Pesanan pembelian simulasi: dua disetujui, satu dibatalkan, satu menunggu persetujuan Manajer.
 */
class PurchaseOrderSeeder extends Seeder
{
    /** [tanggal, kode pemasok, status akhir, catatan, [[kode item, qty, harga beli]]] */
    private const ORDERS = [
        ['2026-11-05', 'SUP-001', DocStatus::Submitted, null, [['RM-KUNYIT', 80, 15000], ['RM-LEMON', 40, 25000]]],
        ['2026-11-08', 'SUP-003', DocStatus::Cancelled, 'Dibatalkan karena pemasok merevisi harga.', [['RM-GULA', 30, 33500]]],
        ['2026-11-14', 'SUP-001', DocStatus::Submitted, null, [['RM-JAHE', 50, 28000], ['RM-SERAI', 30, 12000], ['RM-GULA', 40, 32000]]],
        ['2026-11-21', 'SUP-002', DocStatus::Draft, null, [['PK-SACH', 5000, 350], ['PK-BOX5', 1000, 1200]]],
    ];

    public function run(CreatePurchaseOrder $create, SubmitPurchaseOrder $submit, CancelPurchaseOrder $cancel): void
    {
        $staff = User::where('email', 'demo.pengadaan@aramu.test')->firstOrFail();
        $manager = User::where('email', 'demo.manajer@aramu.test')->firstOrFail();
        $suppliers = Supplier::pluck('id', 'code');
        $items = Item::pluck('id', 'code');

        foreach (self::ORDERS as [$date, $supplier, $status, $notes, $lines]) {
            $order = $create->handle([
                'supplier_id' => $suppliers[$supplier],
                'posting_date' => $date,
                'notes' => $notes,
                'lines' => array_map(fn ($line) => ['item_id' => $items[$line[0]], 'qty' => $line[1], 'rate' => $line[2]], $lines),
            ], $staff);

            if ($status !== DocStatus::Draft) {
                $submit->handle($order, $manager);
            }
            if ($status === DocStatus::Cancelled) {
                $cancel->handle($order, $manager);
            }
        }
    }
}
