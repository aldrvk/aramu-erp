<?php

namespace App\Modules\Purchasing\Http;

use App\Kernel\Decimal;
use App\Kernel\Document\DocumentActions;
use App\Kernel\Document\DocumentPage;
use App\Models\User;
use App\Modules\Purchasing\Models\GoodsReceipt;
use App\Modules\Purchasing\Models\GoodsReceiptItem;

class GoodsReceiptPage
{
    /** @return array<string, mixed> */
    public function index(): array
    {
        $receipts = GoodsReceipt::with(['supplier', 'purchaseOrder', 'lines.item.uom'])->orderByDesc('posting_date')->orderByDesc('id')->get();

        return [
            'docType' => DocumentPage::meta('goods_receipt'),
            'createUrl' => null,
            'createMethod' => 'get',
            'hint' => 'Penerimaan Barang dibuat dari Purchase Order berstatus Final, lewat tombol Buat Penerimaan Barang.',
            'documents' => $receipts->map(fn (GoodsReceipt $receipt) => [
                'no' => $receipt->number,
                'href' => DocumentPage::href($receipt),
                'party' => $receipt->supplier->name,
                'date' => $receipt->posting_date->toDateString(),
                'sourceNo' => $receipt->purchaseOrder->number,
                'value' => $receipt->lines->count() === 1
                    ? ['kind' => 'qty', 'qty' => (float) $receipt->lines[0]->qty, 'unit' => $receipt->lines[0]->item->uom->code]
                    : ['kind' => 'text', 'text' => "{$receipt->lines->count()} barang"],
                'status' => $receipt->status->value,
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    public function show(GoodsReceipt $receipt, User $user): array
    {
        $receipt->load(['supplier', 'purchaseOrder', 'lines.item.uom', 'lines.purchaseOrderItem', 'lines.batch', 'amendedFrom']);

        $fields = [
            ['label' => 'Nomor', 'value' => $receipt->number, 'kind' => 'mono'],
            ['label' => 'Tanggal terima', 'value' => $receipt->posting_date->toDateString(), 'kind' => 'date'],
            ['label' => 'Pemasok', 'value' => $receipt->supplier->name, 'kind' => 'strong'],
            ['label' => 'Dari PO', 'value' => $receipt->purchaseOrder->number, 'kind' => 'mono'],
        ];
        if ($receipt->amendedFrom) {
            $fields[] = ['label' => 'Revisi dari', 'value' => $receipt->amendedFrom->number, 'kind' => 'mono'];
        }

        $total = '0';
        $rows = [];
        foreach ($receipt->lines as $line) {
            $rate = $line->purchaseOrderItem->rate;
            $amount = Decimal::round(bcmul($line->qty, $rate, 6), 2);
            $total = bcadd($total, $amount, 2);

            $rows[] = [
                'item' => $line->item->name,
                'unit' => $line->item->uom->code,
                'direction' => 'in',
                'batch' => $line->batch_code,
                'expiry' => $line->expiry_date?->toDateString(),
                'qty' => (float) $line->qty,
                'rate' => (float) $rate,
                'amount' => (float) $amount,
            ];
        }

        return [
            'docType' => DocumentPage::meta('goods_receipt'),
            'document' => [
                'no' => $receipt->number,
                'status' => $receipt->status->value,
                'note' => $receipt->notes,
                'fields' => $fields,
                'lines' => [
                    'kind' => 'items',
                    'showBatch' => true,
                    'showDirection' => true,
                    'priceLabel' => 'Harga PO',
                    'rows' => $rows,
                ],
                'totals' => [
                    ['label' => 'Total nilai terima', 'amount' => (float) $total, 'tone' => 'strong'],
                ],
            ],
            'actions' => DocumentActions::for($user, $receipt, fn (string $key) => match ($key) {
                'next' => route('purchase_invoice.store', $receipt, false),
                default => route("goods_receipt.{$key}", $receipt, false),
            }),
            'flow' => DocumentPage::flow($user, $receipt),
            'impact' => DocumentPage::impact($receipt),
            'audit' => DocumentPage::audit($receipt),
        ];
    }

    /** @return array<string, mixed> */
    public function form(GoodsReceipt $receipt): array
    {
        $receipt->load(['purchaseOrder.lines', 'lines.item.uom']);
        $remaining = $receipt->purchaseOrder->remainingQty($receipt->id);

        return [
            'receipt' => [
                'number' => $receipt->number,
                'sourceNo' => $receipt->purchaseOrder->number,
                'posting_date' => $receipt->posting_date->toDateString(),
                'notes' => $receipt->notes ?? '',
                'lines' => $receipt->lines->map(fn (GoodsReceiptItem $line) => [
                    'id' => $line->id,
                    'item' => $line->item->name,
                    'unit' => $line->item->uom->code,
                    'remaining' => (float) ($remaining[$line->purchase_order_item_id] ?? '0'),
                    'batch_code' => $line->batch_code,
                    'expiry_date' => $line->expiry_date?->toDateString() ?? '',
                    'qty' => Decimal::plain($line->qty),
                ])->all(),
            ],
            'submitUrl' => route('goods_receipt.update', $receipt, false),
            'backUrl' => route('goods_receipt.show', $receipt, false),
        ];
    }
}
