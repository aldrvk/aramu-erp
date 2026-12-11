<?php

namespace App\Modules\Sales\Http;

use App\Kernel\Document\DocumentActions;
use App\Kernel\Document\DocumentPage;
use App\Kernel\Enums\DocStatus;
use App\Kernel\Tax;
use App\Models\User;
use App\Modules\Inventory\Enums\ItemType;
use App\Modules\Inventory\Models\Item;
use App\Modules\Sales\Models\Customer;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderItem;

/**
 * Props Inertia untuk halaman Sales Order. Daftar dan detail memakai halaman dokumen bersama.
 */
class SalesOrderPage
{
    /** @return array<string, mixed> */
    public function index(): array
    {
        $orders = SalesOrder::with('customer')->orderByDesc('posting_date')->orderByDesc('id')->get();

        return [
            'docType' => DocumentPage::meta('sales_order'),
            'createUrl' => route('sales_order.create', [], false),
            'createMethod' => 'get',
            'hint' => null,
            'documents' => $orders->map(fn (SalesOrder $order) => [
                'no' => $order->number,
                'href' => DocumentPage::href($order),
                'party' => $order->customer->name,
                'date' => $order->posting_date->toDateString(),
                'sourceNo' => null,
                'value' => ['kind' => 'money', 'amount' => (float) $this->total($order)],
                'status' => $order->status->value,
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    public function show(SalesOrder $order, User $user): array
    {
        $order->load(['customer', 'lines.item.uom', 'amendedFrom']);
        $ppn = Tax::ppn($order->subtotal);

        $fields = [
            ['label' => 'Nomor', 'value' => $order->number, 'kind' => 'mono'],
            ['label' => 'Tanggal posting', 'value' => $order->posting_date->toDateString(), 'kind' => 'date'],
            ['label' => 'Pelanggan', 'value' => $order->customer->name, 'kind' => 'strong'],
        ];
        if ($order->status === DocStatus::Submitted) {
            $fields[] = ['label' => 'Status kirim', 'value' => $order->deliveryStatus(), 'kind' => 'strong'];
        }
        if ($order->amendedFrom) {
            $fields[] = ['label' => 'Revisi dari', 'value' => $order->amendedFrom->number, 'kind' => 'mono'];
        }

        return [
            'docType' => DocumentPage::meta('sales_order'),
            'document' => [
                'no' => $order->number,
                'status' => $order->status->value,
                'note' => $order->notes,
                'fields' => $fields,
                'lines' => [
                    'kind' => 'items',
                    'showBatch' => false,
                    'showDirection' => false,
                    'priceLabel' => 'Harga',
                    'rows' => $order->lines->map(fn (SalesOrderItem $line) => [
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
            'actions' => DocumentActions::for($user, $order, fn (string $key) => $key === 'next'
                ? route('delivery_note.store', $order, false)
                : route("sales_order.{$key}", $order, false)),
            'flow' => DocumentPage::flow($user, $order),
            'impact' => DocumentPage::impact($order),
            'audit' => DocumentPage::audit($order),
        ];
    }

    /** @return array<string, mixed> */
    public function form(?SalesOrder $order = null): array
    {
        $order?->load('lines');

        return [
            'order' => $order ? [
                'number' => $order->number,
                'customer_id' => $order->customer_id,
                'posting_date' => $order->posting_date->toDateString(),
                'notes' => $order->notes ?? '',
                'lines' => $order->lines->map(fn (SalesOrderItem $line) => [
                    'item_id' => $line->item_id,
                    'qty' => $line->qty,
                    'rate' => $line->rate,
                ])->all(),
            ] : null,
            'submitUrl' => $order ? route('sales_order.update', $order, false) : route('sales_order.store', [], false),
            'backUrl' => $order ? DocumentPage::href($order) : route('sales_order.index', [], false),
            'today' => today()->toDateString(),
            'customers' => Customer::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'items' => Item::with('uom')
                ->where('item_type', ItemType::FinishedGood)->where('is_active', true)
                ->orderBy('code')->get()
                ->map(fn (Item $item) => [
                    'id' => $item->id,
                    'code' => $item->code,
                    'name' => $item->name,
                    'unit' => $item->uom->code,
                    'price' => $item->selling_price,
                ]),
        ];
    }

    private function total(SalesOrder $order): string
    {
        return bcadd($order->subtotal, Tax::ppn($order->subtotal), 2);
    }
}
