<?php

namespace App\Modules\Purchasing\Http;

use App\Kernel\Document\DocumentActions;
use App\Kernel\Document\DocumentPage;
use App\Kernel\Enums\DocStatus;
use App\Models\User;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Purchasing\Models\PurchaseInvoiceItem;

class PurchaseInvoicePage
{
    /** @return array<string, mixed> */
    public function index(): array
    {
        $invoices = PurchaseInvoice::with(['supplier', 'goodsReceipt'])->orderByDesc('posting_date')->orderByDesc('id')->get();

        return [
            'docType' => DocumentPage::meta('purchase_invoice'),
            'createUrl' => null,
            'createMethod' => 'get',
            'hint' => 'Tagihan Pemasok dibuat dari Penerimaan Barang berstatus Final, lewat tombol Buat Tagihan Pemasok.',
            'documents' => $invoices->map(fn (PurchaseInvoice $invoice) => [
                'no' => $invoice->number,
                'href' => DocumentPage::href($invoice),
                'party' => $invoice->supplier->name,
                'date' => $invoice->posting_date->toDateString(),
                'sourceNo' => $invoice->goodsReceipt->number,
                'value' => ['kind' => 'money', 'amount' => (float) $invoice->total],
                'status' => $invoice->status->value,
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    public function show(PurchaseInvoice $invoice, User $user): array
    {
        $invoice->load(['supplier', 'goodsReceipt', 'lines.item.uom', 'amendedFrom']);

        $fields = [
            ['label' => 'Nomor', 'value' => $invoice->number, 'kind' => 'mono'],
            ['label' => 'Tanggal tagihan', 'value' => $invoice->posting_date->toDateString(), 'kind' => 'date'],
            ['label' => 'Pemasok', 'value' => $invoice->supplier->name, 'kind' => 'strong'],
            ['label' => 'Dari Penerimaan', 'value' => $invoice->goodsReceipt->number, 'kind' => 'mono'],
        ];
        if ($invoice->status === DocStatus::Submitted) {
            $fields[] = ['label' => 'Pelunasan', 'value' => $invoice->paymentStatus(), 'kind' => 'strong'];
            $fields[] = ['label' => 'Sisa hutang', 'value' => 'Rp '.number_format((float) $invoice->outstanding(), 0, ',', '.'), 'kind' => 'strong'];
        }
        if ($invoice->amendedFrom) {
            $fields[] = ['label' => 'Revisi dari', 'value' => $invoice->amendedFrom->number, 'kind' => 'mono'];
        }

        return [
            'docType' => DocumentPage::meta('purchase_invoice'),
            'document' => [
                'no' => $invoice->number,
                'status' => $invoice->status->value,
                'note' => $invoice->notes,
                'fields' => $fields,
                'lines' => [
                    'kind' => 'items',
                    'showBatch' => false,
                    'showDirection' => false,
                    'priceLabel' => 'Harga PO',
                    'rows' => $invoice->lines->map(fn (PurchaseInvoiceItem $line) => [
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
                    ['label' => 'Subtotal (DPP)', 'amount' => (float) $invoice->subtotal, 'tone' => null],
                    ['label' => 'PPN Masukan 12% x DPP nilai lain 11/12', 'amount' => (float) $invoice->tax, 'tone' => 'muted'],
                    ['label' => 'Total', 'amount' => (float) $invoice->total, 'tone' => 'strong'],
                ],
            ],
            'actions' => DocumentActions::for($user, $invoice, fn (string $key) => match ($key) {
                'next' => route('supplier_payment.store', $invoice, false),
                default => route("purchase_invoice.{$key}", $invoice, false),
            }),
            'flow' => DocumentPage::flow($user, $invoice),
            'impact' => DocumentPage::impact($invoice),
            'audit' => DocumentPage::audit($invoice),
        ];
    }

    /** @return array<string, mixed> */
    public function form(PurchaseInvoice $invoice): array
    {
        $invoice->load('goodsReceipt');

        return [
            'invoice' => [
                'number' => $invoice->number,
                'sourceNo' => $invoice->goodsReceipt->number,
                'posting_date' => $invoice->posting_date->toDateString(),
                'notes' => $invoice->notes ?? '',
                'total' => (float) $invoice->total,
            ],
            'submitUrl' => route('purchase_invoice.update', $invoice, false),
            'backUrl' => route('purchase_invoice.show', $invoice, false),
        ];
    }
}
