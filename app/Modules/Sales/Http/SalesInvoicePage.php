<?php

namespace App\Modules\Sales\Http;

use App\Kernel\Document\DocumentActions;
use App\Kernel\Document\DocumentPage;
use App\Kernel\Enums\DocStatus;
use App\Models\User;
use App\Modules\Sales\Models\SalesInvoice;
use App\Modules\Sales\Models\SalesInvoiceItem;

/**
 * Props Inertia untuk halaman Faktur Penjualan. Daftar dan detail memakai halaman dokumen bersama.
 */
class SalesInvoicePage
{
    /** @return array<string, mixed> */
    public function index(): array
    {
        $invoices = SalesInvoice::with(['customer', 'deliveryNote'])->orderByDesc('posting_date')->orderByDesc('id')->get();

        return [
            'docType' => DocumentPage::meta('sales_invoice'),
            'createUrl' => null,
            'createMethod' => 'post',
            'hint' => 'Dibuat dari Surat Jalan yang sudah final lewat tombol "Buat Faktur Penjualan" di dokumen sumber.',
            'documents' => $invoices->map(fn (SalesInvoice $invoice) => [
                'no' => $invoice->number,
                'href' => DocumentPage::href($invoice),
                'party' => $invoice->customer->name,
                'date' => $invoice->posting_date->toDateString(),
                'sourceNo' => $invoice->deliveryNote->number,
                'value' => ['kind' => 'money', 'amount' => (float) $invoice->total],
                'status' => $invoice->status->value,
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    public function show(SalesInvoice $invoice, User $user): array
    {
        $invoice->load(['customer', 'deliveryNote.salesOrder', 'amendedFrom', 'lines.item.uom']);

        $fields = [
            ['label' => 'Nomor', 'value' => $invoice->number, 'kind' => 'mono'],
            ['label' => 'Tanggal faktur', 'value' => $invoice->posting_date->toDateString(), 'kind' => 'date'],
            ['label' => 'Pelanggan', 'value' => $invoice->customer->name, 'kind' => 'strong'],
            ['label' => 'Dokumen sumber', 'value' => $invoice->deliveryNote->number, 'kind' => 'mono'],
            ['label' => 'Sales Order', 'value' => $invoice->deliveryNote->salesOrder->number, 'kind' => 'mono'],
        ];
        if ($invoice->status === DocStatus::Submitted) {
            $fields[] = ['label' => 'Status pelunasan', 'value' => $invoice->paymentStatus(), 'kind' => 'strong'];
        }
        if ($invoice->amendedFrom) {
            $fields[] = ['label' => 'Revisi dari', 'value' => $invoice->amendedFrom->number, 'kind' => 'mono'];
        }

        return [
            'docType' => DocumentPage::meta('sales_invoice'),
            'document' => [
                'no' => $invoice->number,
                'status' => $invoice->status->value,
                'note' => $invoice->notes,
                'fields' => $fields,
                'lines' => [
                    'kind' => 'items',
                    'showBatch' => false,
                    'showDirection' => false,
                    'priceLabel' => 'Harga',
                    'rows' => $invoice->lines->map(fn (SalesInvoiceItem $line) => [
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
                    ['label' => 'PPN 12% x DPP nilai lain 11/12', 'amount' => (float) $invoice->tax, 'tone' => 'muted'],
                    ['label' => 'Total tagihan', 'amount' => (float) $invoice->total, 'tone' => 'strong'],
                    ...($invoice->status === DocStatus::Submitted
                        ? [['label' => 'Sisa tagihan (setelah draf dan final)', 'amount' => (float) $invoice->outstanding(), 'tone' => 'muted']]
                        : []),
                ],
            ],
            'actions' => DocumentActions::for($user, $invoice, fn (string $key) => $key === 'next'
                ? route('customer_payment.store', $invoice, false)
                : route("sales_invoice.{$key}", $invoice, false)),
            'flow' => DocumentPage::flow($user, $invoice),
            'impact' => DocumentPage::impact($invoice),
            'audit' => DocumentPage::audit($invoice),
        ];
    }

    /** @return array<string, mixed> */
    public function form(SalesInvoice $invoice): array
    {
        $invoice->load('deliveryNote');

        return [
            'invoice' => [
                'number' => $invoice->number,
                'sourceNo' => $invoice->deliveryNote->number,
                'posting_date' => $invoice->posting_date->toDateString(),
                'notes' => $invoice->notes ?? '',
                'total' => (float) $invoice->total,
            ],
            'submitUrl' => route('sales_invoice.update', $invoice, false),
            'backUrl' => DocumentPage::href($invoice),
        ];
    }
}
