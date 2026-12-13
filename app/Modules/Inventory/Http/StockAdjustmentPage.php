<?php

namespace App\Modules\Inventory\Http;

use App\Kernel\Decimal;
use App\Kernel\Document\DocumentActions;
use App\Kernel\Document\DocumentPage;
use App\Models\User;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Item;
use App\Modules\Inventory\Models\StockAdjustment;
use App\Modules\Inventory\Models\StockAdjustmentItem;
use App\Modules\Inventory\Models\Warehouse;

class StockAdjustmentPage
{
    /** @return array<string, mixed> */
    public function index(): array
    {
        $adjustments = StockAdjustment::with('lines.warehouse')->orderByDesc('posting_date')->orderByDesc('id')->get();

        return [
            'docType' => DocumentPage::meta('stock_adjustment'),
            'createUrl' => route('stock_adjustment.create', [], false),
            'createMethod' => 'get',
            'hint' => null,
            'documents' => $adjustments->map(fn (StockAdjustment $adj) => [
                'no' => $adj->number,
                'href' => DocumentPage::href($adj),
                'party' => $adj->lines->first()?->warehouse->name ?? 'Gudang',
                'date' => $adj->posting_date->toDateString(),
                'sourceNo' => null,
                'value' => ['kind' => 'money', 'amount' => (float) $adj->total_value],
                'status' => $adj->status->value,
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    public function show(StockAdjustment $adjustment, User $user): array
    {
        $adjustment->load(['lines.item.uom', 'lines.warehouse', 'lines.batch', 'amendedFrom']);

        $fields = [
            ['label' => 'Nomor', 'value' => $adjustment->number, 'kind' => 'mono'],
            ['label' => 'Tanggal penyesuaian', 'value' => $adjustment->posting_date->toDateString(), 'kind' => 'date'],
        ];
        if ($adjustment->amendedFrom) {
            $fields[] = ['label' => 'Revisi dari', 'value' => $adjustment->amendedFrom->number, 'kind' => 'mono'];
        }

        return [
            'docType' => DocumentPage::meta('stock_adjustment'),
            'document' => [
                'no' => $adjustment->number,
                'status' => $adjustment->status->value,
                'note' => $adjustment->reason,
                'fields' => $fields,
                'lines' => [
                    'kind' => 'items',
                    'showBatch' => true,
                    'showDirection' => true,
                    'priceLabel' => 'Nilai satuan',
                    'rows' => $adjustment->lines->map(fn (StockAdjustmentItem $line) => [
                        'item' => $line->item->name,
                        'unit' => $line->item->uom->code,
                        'direction' => $line->direction === 'in' ? 'IN' : 'OUT',
                        'batch' => $line->batch->code,
                        'expiry' => $line->batch->expiry_date?->toDateString(),
                        'qty' => (float) $line->qty,
                        'rate' => (float) $line->rate,
                        'amount' => (float) $line->value,
                    ])->all(),
                ],
                'totals' => [
                    ['label' => 'Total nilai penyesuaian', 'amount' => (float) $adjustment->total_value, 'tone' => 'strong'],
                ],
            ],
            'actions' => DocumentActions::for($user, $adjustment, fn (string $key) => route("stock_adjustment.{$key}", $adjustment, false)),
            'flow' => DocumentPage::flow($user, $adjustment),
            'impact' => DocumentPage::impact($adjustment),
            'audit' => DocumentPage::audit($adjustment),
        ];
    }

    /** @return array<string, mixed> */
    public function form(?StockAdjustment $adjustment = null): array
    {
        $adjustment?->load('lines');

        return [
            'adjustment' => $adjustment ? [
                'number' => $adjustment->number,
                'posting_date' => $adjustment->posting_date->toDateString(),
                'reason' => $adjustment->reason ?? '',
                'lines' => $adjustment->lines->map(fn (StockAdjustmentItem $line) => [
                    'item_id' => $line->item_id,
                    'warehouse_id' => $line->warehouse_id,
                    'batch_id' => $line->batch_id,
                    'direction' => $line->direction,
                    'qty' => Decimal::plain($line->qty),
                    'rate' => Decimal::plain($line->rate),
                ])->all(),
            ] : null,
            'submitUrl' => $adjustment ? route('stock_adjustment.update', $adjustment, false) : route('stock_adjustment.store', [], false),
            'backUrl' => $adjustment ? DocumentPage::href($adjustment) : route('stock_adjustment.index', [], false),
            'today' => today()->toDateString(),
            'items' => Item::with('uom')->where('is_active', true)->orderBy('code')->get()
                ->map(fn (Item $item) => ['id' => $item->id, 'code' => $item->code, 'name' => $item->name, 'unit' => $item->uom->code, 'default_warehouse_id' => $item->default_warehouse_id]),
            'warehouses' => Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'batches' => Batch::orderBy('code')->get(['id', 'code', 'item_id', 'status']),
        ];
    }
}
