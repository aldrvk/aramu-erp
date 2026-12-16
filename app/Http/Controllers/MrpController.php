<?php

namespace App\Http\Controllers;

use App\Kernel\Enums\DocStatus;
use App\Kernel\StockLedger\StockBalance;
use App\Modules\Inventory\Enums\BatchStatus;
use App\Modules\Inventory\Models\Item;
use App\Modules\Manufacturing\Models\Bom;
use App\Modules\Purchasing\Actions\CreatePurchaseOrder;
use App\Modules\Purchasing\Models\Supplier;
use App\Modules\Sales\Models\SalesOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * MRP sederhana: menghitung kebutuhan bahan dari Sales Order terbuka dan BoM final terbaru,
 * membandingkannya dengan stok tersedia + stok minimum, serta dapat membuat draf PO langsung.
 */
class MrpController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $this->requirePermission('stock_report.view');

        return Inertia::render('inventory/Mrp', [
            'rows' => $this->computeRows(),
            'canCreatePo' => $request->user()->can('purchase_order.create'),
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function createPo(Request $request, CreatePurchaseOrder $createPo): RedirectResponse
    {
        $this->requirePermission('purchase_order.create');

        $data = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
        ]);

        $shortages = array_values(array_filter($this->computeRows(), fn (array $r) => $r['shortage'] > 0));
        if ($shortages === []) {
            Inertia::flash('toast', ['kind' => 'error', 'message' => 'Tidak ada kekurangan bahan untuk dibuatkan PO.']);

            return to_route('mrp');
        }

        $po = $createPo->handle([
            'supplier_id' => $data['supplier_id'],
            'posting_date' => today()->toDateString(),
            'notes' => 'Dibuat otomatis dari kekurangan MRP.',
            'lines' => array_map(fn (array $r) => [
                'item_id' => $r['item_id'],
                'qty' => $r['shortage'],
                'rate' => '10000',
            ], $shortages),
        ], $request->user());

        Inertia::flash('toast', ['kind' => 'success', 'message' => "Draf {$po->number} dibuat dari kekurangan MRP. Lengkapi harga beli sebelum diajukan."]);

        return to_route('purchase_order.edit', $po);
    }

    /** @return list<array<string, mixed>> */
    private function computeRows(): array
    {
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
                        'item_id' => $comp->item_id,
                        'code' => $comp->item->code,
                        'name' => $comp->item->name,
                        'unit' => $comp->item->uom->code,
                        'min_stock' => (string) ($comp->item->min_stock ?? '0'),
                    ];
                }
            }
        }

        // Ikutkan item yang stoknya di bawah min_stock meskipun tidak ada SO terbuka.
        foreach (Item::with('uom')->where('min_stock', '>', 0)->where('is_active', true)->get() as $item) {
            if (! isset($needed[$item->id])) {
                $needed[$item->id] = '0.0000';
                $meta[$item->id] = [
                    'item_id' => $item->id,
                    'code' => $item->code,
                    'name' => $item->name,
                    'unit' => $item->uom->code,
                    'min_stock' => (string) $item->min_stock,
                ];
            }
        }

        $rows = [];
        foreach ($needed as $itemId => $reqQty) {
            $available = (string) StockBalance::where('item_id', $itemId)
                ->whereHas('batch', fn ($q) => $q->where('status', BatchStatus::Available))
                ->sum('qty');
            $available = bcadd($available, '0', 4);
            $target = bcadd($reqQty, $meta[$itemId]['min_stock'], 4);
            $diff = bcsub($available, $target, 4);

            $rows[] = [
                'item_id' => $meta[$itemId]['item_id'],
                'code' => $meta[$itemId]['code'],
                'name' => $meta[$itemId]['name'],
                'unit' => $meta[$itemId]['unit'],
                'required' => (float) $reqQty,
                'min_stock' => (float) $meta[$itemId]['min_stock'],
                'available' => (float) $available,
                'shortage' => bccomp($diff, '0', 4) < 0 ? (float) ltrim($diff, '-') : 0,
            ];
        }

        usort($rows, fn ($a, $b) => $b['shortage'] <=> $a['shortage']);

        return $rows;
    }
}
