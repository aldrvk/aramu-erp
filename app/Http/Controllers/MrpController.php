<?php

namespace App\Http\Controllers;

use App\Kernel\Enums\DocStatus;
use App\Kernel\StockLedger\StockBalance;
use App\Modules\Inventory\Enums\BatchStatus;
use App\Modules\Manufacturing\Models\Bom;
use App\Modules\Sales\Models\SalesOrder;
use Inertia\Inertia;
use Inertia\Response;

/**
 * MRP sederhana: menghitung kebutuhan bahan dari Sales Order terbuka dan BoM final terbaru,
 * lalu membandingkannya dengan stok tersedia (tanpa karantina/ditolak).
 */
class MrpController extends Controller
{
    public function __invoke(): Response
    {
        $this->requirePermission('stock_report.view');

        $needed = [];
        $meta = [];

        $orders = SalesOrder::with('lines.item')->where('status', DocStatus::Submitted)->get();
        foreach ($orders as $order) {
            $remaining = $order->remainingQty();
            foreach ($order->lines as $line) {
                $qtyLeft = $remaining[$line->id] ?? '0';
                if (bccomp($qtyLeft, '0', 4) <= 0) {
                    continue;
                }

                $bom = Bom::with('lines.item.uom')
                    ->where('item_id', $line->item_id)
                    ->where('status', DocStatus::Submitted)
                    ->orderByDesc('submitted_at')
                    ->orderByDesc('id')
                    ->first();

                if (! $bom) {
                    continue;
                }

                $ratio = bcdiv($qtyLeft, $bom->output_qty, 8);
                foreach ($bom->lines as $comp) {
                    $req = bcmul($comp->qty, $ratio, 4);
                    $needed[$comp->item_id] = bcadd($needed[$comp->item_id] ?? '0', $req, 4);
                    $meta[$comp->item_id] = [
                        'code' => $comp->item->code,
                        'name' => $comp->item->name,
                        'unit' => $comp->item->uom->code,
                    ];
                }
            }
        }

        $rows = [];
        foreach ($needed as $itemId => $reqQty) {
            $available = (string) StockBalance::where('item_id', $itemId)
                ->whereHas('batch', fn ($q) => $q->where('status', BatchStatus::Available))
                ->sum('qty');
            $available = bcadd($available, '0', 4);
            $diff = bcsub($available, $reqQty, 4);

            $rows[] = [
                'code' => $meta[$itemId]['code'],
                'name' => $meta[$itemId]['name'],
                'unit' => $meta[$itemId]['unit'],
                'required' => (float) $reqQty,
                'available' => (float) $available,
                'shortage' => bccomp($diff, '0', 4) < 0 ? (float) ltrim($diff, '-') : 0,
            ];
        }

        usort($rows, fn ($a, $b) => $b['shortage'] <=> $a['shortage']);

        return Inertia::render('inventory/Mrp', ['rows' => $rows]);
    }
}
