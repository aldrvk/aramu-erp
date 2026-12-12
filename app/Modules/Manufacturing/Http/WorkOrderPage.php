<?php

namespace App\Modules\Manufacturing\Http;

use App\Kernel\Decimal;
use App\Kernel\Document\DocumentActions;
use App\Kernel\Document\DocumentPage;
use App\Kernel\Enums\DocStatus;
use App\Models\User;
use App\Modules\Inventory\Enums\ItemType;
use App\Modules\Inventory\Models\Item;
use App\Modules\Manufacturing\Models\Bom;
use App\Modules\Manufacturing\Models\WorkOrder;

class WorkOrderPage
{
    /** @return array<string, mixed> */
    public function index(): array
    {
        $orders = WorkOrder::with(['item.uom', 'bom'])->orderByDesc('posting_date')->orderByDesc('id')->get();

        return [
            'docType' => DocumentPage::meta('work_order'),
            'createUrl' => route('work_order.create', [], false),
            'createMethod' => 'get',
            'hint' => null,
            'documents' => $orders->map(fn (WorkOrder $order) => [
                'no' => $order->number,
                'href' => DocumentPage::href($order),
                'party' => $order->item->name,
                'date' => $order->posting_date->toDateString(),
                'sourceNo' => $order->bom->number,
                'value' => ['kind' => 'qty', 'qty' => (float) $order->qty, 'unit' => $order->item->uom->code],
                'status' => $order->status->value,
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    public function show(WorkOrder $order, User $user): array
    {
        $order->load(['item.uom', 'bom', 'amendedFrom']);

        $fields = [
            ['label' => 'Nomor', 'value' => $order->number, 'kind' => 'mono'],
            ['label' => 'Tanggal rencana', 'value' => $order->posting_date->toDateString(), 'kind' => 'date'],
            ['label' => 'Produk jadi', 'value' => $order->item->name, 'kind' => 'strong'],
            ['label' => 'Dari BoM', 'value' => $order->bom->number, 'kind' => 'mono'],
            ['label' => 'Qty rencana', 'value' => Decimal::plain($order->qty).' '.$order->item->uom->code, 'kind' => null],
        ];
        if ($order->amendedFrom) {
            $fields[] = ['label' => 'Revisi dari', 'value' => $order->amendedFrom->number, 'kind' => 'mono'];
        }

        return [
            'docType' => DocumentPage::meta('work_order'),
            'document' => [
                'no' => $order->number,
                'status' => $order->status->value,
                'note' => $order->notes,
                'fields' => $fields,
                'lines' => [
                    'kind' => 'items',
                    'showBatch' => false,
                    'showDirection' => false,
                    'priceLabel' => null,
                    'rows' => collect($order->requiredMaterials())->map(fn (array $mat) => [
                        'item' => $mat['item']->name,
                        'unit' => $mat['item']->uom->code,
                        'direction' => null,
                        'batch' => null,
                        'expiry' => null,
                        'qty' => (float) $mat['qty'],
                        'rate' => null,
                        'amount' => null,
                    ])->all(),
                ],
                'totals' => [],
            ],
            'actions' => DocumentActions::for($user, $order, fn (string $key) => match ($key) {
                'next' => route('production_entry.store', $order, false),
                default => route("work_order.{$key}", $order, false),
            }),
            'flow' => DocumentPage::flow($user, $order),
            'impact' => DocumentPage::impact($order),
            'audit' => DocumentPage::audit($order),
        ];
    }

    /** @return array<string, mixed> */
    public function form(?WorkOrder $order = null): array
    {
        $productIdsWithBom = Bom::where('status', DocStatus::Submitted)->pluck('item_id')->unique();

        return [
            'order' => $order ? [
                'number' => $order->number,
                'item_id' => $order->item_id,
                'bomNo' => $order->bom->number,
                'posting_date' => $order->posting_date->toDateString(),
                'qty' => Decimal::plain($order->qty),
                'notes' => $order->notes ?? '',
            ] : null,
            'submitUrl' => $order ? route('work_order.update', $order, false) : route('work_order.store', [], false),
            'backUrl' => $order ? DocumentPage::href($order) : route('work_order.index', [], false),
            'today' => today()->toDateString(),
            'products' => Item::with('uom')
                ->where('item_type', ItemType::FinishedGood->value)
                ->whereIn('id', $productIdsWithBom)
                ->where('is_active', true)
                ->orderBy('code')->get()
                ->map(fn (Item $item) => ['id' => $item->id, 'code' => $item->code, 'name' => $item->name, 'unit' => $item->uom->code]),
        ];
    }
}
