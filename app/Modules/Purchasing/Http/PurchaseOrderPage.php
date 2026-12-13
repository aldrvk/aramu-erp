<?php

namespace App\Modules\Purchasing\Http;

use App\Kernel\Document\DocumentActions;
use App\Kernel\Document\DocumentPage;
use App\Kernel\Enums\DocStatus;
use App\Kernel\Tax;
use App\Models\User;
use App\Modules\Inventory\Models\Item;
use App\Modules\Purchasing\Models\PurchaseOrder;
use App\Modules\Purchasing\Models\PurchaseOrderItem;
use App\Modules\Purchasing\Models\Supplier;

/**
 * Props Inertia untuk halaman Purchase Order. Daftar dan detail memakai halaman dokumen bersama.
 */
class PurchaseOrderPage
{
    /** @return array<string, mixed> */
    public function index(): array
    {
        $orders = PurchaseOrder::with('supplier')->orderByDesc('posting_date')->orderByDesc('id')->get();

        return [
            'docType' => DocumentPage::meta('purchase_order'),
            'createUrl' => route('purchase_order.create', [], false),
            'createMethod' => 'get',
            'hint' => null,
            'documents' => $orders->map(fn (PurchaseOrder $order) => [
                'no' => $order->number,
                'href' => DocumentPage::href($order),
                'party' => $order->supplier->name,
                'date' => $order->posting_date->toDateString(),
                'sourceNo' => null,
                'value' => ['kind' => 'money', 'amount' => (float) $this->total($order)],
                'status' => $order->status->value,
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    public function show(PurchaseOrder $order, User $user): array
    {
        $order->load(['supplier', 'lines.item.uom', 'amendedFrom']);
        $ppn = Tax::ppn($order->subtotal);

        $fields = [
            ['label' => 'Nomor', 'value' => $order->number, 'kind' => 'mono'],
            ['label' => 'Tanggal posting', 'value' => $order->posting_date->toDateString(), 'kind' => 'date'],
            ['label' => 'Pemasok', 'value' => $order->supplier->name, 'kind' => 'strong'],
        ];
        if ($order->status === DocStatus::Submitted) {
            $fields[] = ['label' => 'Penerimaan', 'value' => $order->receiptStatus(), 'kind' => 'strong'];
        }
        if ($order->amendedFrom) {
            $fields[] = ['label' => 'Revisi dari', 'value' => $order->amendedFrom->number, 'kind' => 'mono'];
        }

        return [
            'docType' => DocumentPage::meta('purchase_order'),
            'document' => [
                'no' => $order->number,
                'status' => $order->status->value,
                'note' => $order->notes,
                'fields' => $fields,
                'lines' => [
                    'kind' => 'items',
                    'showBatch' => false,
                    'showDirection' => false,
                    'priceLabel' => 'Harga beli',
                    'rows' => $order->lines->map(fn (PurchaseOrderItem $line) => [
                        'item' => $line->item->name,
                        'unit' => $line->item->uom->code,
                        'direction' => null,
                        'batch' => null,
                        'expiry' => null,
                        'qty' => (float) $line->qty,
                        'rate' => (float) $line->rate,
                        'amount' => (float) $line->amount,
                    ])->all(),
                ],
                'totals' => [
                    ['label' => 'Subtotal (DPP)', 'amount' => (float) $order->subtotal, 'tone' => null],
                    ['label' => 'PPN 12% x DPP nilai lain 11/12', 'amount' => (float) $ppn, 'tone' => 'muted'],
                    ['label' => 'Total', 'amount' => (float) bcadd($order->subtotal, $ppn, 2), 'tone' => 'strong'],
                ],
            ],
            'actions' => DocumentActions::for($user, $order, fn (string $key) => match ($key) {
                'next' => route('goods_receipt.store', $order, false),
                default => route("purchase_order.{$key}", $order, false),
            }),
            'flow' => DocumentPage::flow($user, $order),
            'impact' => DocumentPage::impact($order),
            'audit' => DocumentPage::audit($order),
        ];
    }

    /** @return array<string, mixed> */
    public function form(?PurchaseOrder $order = null): array
    {
        $order?->load('lines');

        return [
            'order' => $order ? [
                'number' => $order->number,
                'supplier_id' => $order->supplier_id,
                'posting_date' => $order->posting_date->toDateString(),
                'notes' => $order->notes ?? '',
                'lines' => $order->lines->map(fn (PurchaseOrderItem $line) => [
                    'item_id' => $line->item_id,
                    'qty' => $line->qty,
                    'rate' => $line->rate,
                ])->all(),
            ] : null,
            'submitUrl' => $order ? route('purchase_order.update', $order, false) : route('purchase_order.store', [], false),
            'backUrl' => $order ? DocumentPage::href($order) : route('purchase_order.index', [], false),
            'today' => today()->toDateString(),
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'items' => Item::with('uom')
                ->whereIn('item_type', PurchaseOrder::PURCHASABLE)->where('is_active', true)
                ->orderBy('code')->get()
                ->map(fn (Item $item) => [
                    'id' => $item->id,
                    'code' => $item->code,
                    'name' => $item->name,
                    'unit' => $item->uom->code,
                ]),
        ];
    }

    private function total(PurchaseOrder $order): string
    {
        return bcadd($order->subtotal, Tax::ppn($order->subtotal), 2);
    }
}
