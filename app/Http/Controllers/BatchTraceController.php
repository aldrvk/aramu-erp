<?php

namespace App\Http\Controllers;

use App\Kernel\StockLedger\StockLedgerEntry;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Manufacturing\Models\ProductionEntry;
use App\Modules\Manufacturing\Models\QualityCheck;
use App\Modules\Purchasing\Models\GoodsReceipt;
use App\Modules\Sales\Models\DeliveryNote;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Penelusuran bets dari sumber (pemasok / hasil produksi) sampai pemakaian / pengiriman ke pelanggan.
 */
class BatchTraceController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $this->requirePermission('stock_report.view');

        $batchId = $request->integer('batch_id') ?: null;
        $batch = $batchId ? Batch::with('item.uom')->find($batchId) : null;

        $events = [];
        if ($batch) {
            foreach (StockLedgerEntry::with('warehouse')->where('batch_id', $batch->id)->orderBy('posting_date')->orderBy('id')->get() as $entry) {
                $party = $this->resolveParty($entry->voucher_type, $entry->voucher_number);
                $events[] = [
                    'id' => $entry->id,
                    'date' => $entry->posting_date->toDateString(),
                    'voucher' => $entry->voucher_number,
                    'type' => config("aramu_permissions.documents.{$entry->voucher_type}.label", ucfirst($entry->voucher_type)),
                    'warehouse' => $entry->warehouse->name,
                    'party' => $party,
                    'qty' => (float) $entry->qty,
                    'unit' => $batch->item->uom->code,
                ];
            }
        }

        $qcs = $batch
            ? QualityCheck::where('batch_id', $batch->id)->orderBy('posting_date')->get()
                ->map(fn (QualityCheck $qc) => [
                    'no' => $qc->number,
                    'date' => $qc->posting_date->toDateString(),
                    'result' => $qc->result === QualityCheck::PASSED ? 'Lolos' : 'Gagal',
                    'status' => $qc->status->label(),
                ])->all()
            : [];

        return Inertia::render('inventory/BatchTrace', [
            'batches' => Batch::with('item')->orderBy('code')->get()->map(fn (Batch $b) => [
                'id' => $b->id,
                'code' => $b->code,
                'item' => $b->item->name,
                'status' => $b->status->label(),
            ]),
            'selected' => $batch ? [
                'id' => $batch->id,
                'code' => $batch->code,
                'item' => $batch->item->name,
                'status' => $batch->status->label(),
                'expiry' => $batch->expiry_date?->toDateString(),
            ] : null,
            'events' => $events,
            'qcs' => $qcs,
        ]);
    }

    private function resolveParty(string $type, string $number): string
    {
        return match ($type) {
            'goods_receipt' => GoodsReceipt::with('supplier')->where('number', $number)->first()?->supplier->name ?? '-',
            'delivery_note' => DeliveryNote::with('customer')->where('number', $number)->first()?->customer->name ?? '-',
            'production_entry' => ProductionEntry::with('item')->where('number', $number)->first()?->item->name ?? '-',
            default => '-',
        };
    }
}
