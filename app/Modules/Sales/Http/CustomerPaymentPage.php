<?php

namespace App\Modules\Sales\Http;

use App\Kernel\Document\DocumentActions;
use App\Kernel\Document\DocumentPage;
use App\Models\User;
use App\Modules\Accounting\Models\Account;
use App\Modules\Sales\Models\CustomerPayment;

/**
 * Props Inertia untuk halaman Penerimaan Kas. Daftar dan detail memakai halaman dokumen bersama.
 */
class CustomerPaymentPage
{
    /** @return array<string, mixed> */
    public function index(): array
    {
        $payments = CustomerPayment::with(['customer', 'salesInvoice'])->orderByDesc('posting_date')->orderByDesc('id')->get();

        return [
            'docType' => DocumentPage::meta('customer_payment'),
            'createUrl' => null,
            'createMethod' => 'post',
            'hint' => 'Dibuat dari Faktur Penjualan yang sudah final lewat tombol "Buat Penerimaan Kas" di dokumen sumber.',
            'documents' => $payments->map(fn (CustomerPayment $payment) => [
                'no' => $payment->number,
                'href' => DocumentPage::href($payment),
                'party' => $payment->customer->name,
                'date' => $payment->posting_date->toDateString(),
                'sourceNo' => $payment->salesInvoice->number,
                'value' => ['kind' => 'money', 'amount' => (float) $payment->amount],
                'status' => $payment->status->value,
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    public function show(CustomerPayment $payment, User $user): array
    {
        $payment->load(['customer', 'account', 'salesInvoice', 'amendedFrom']);
        $invoice = $payment->salesInvoice;

        $fields = [
            ['label' => 'Nomor', 'value' => $payment->number, 'kind' => 'mono'],
            ['label' => 'Tanggal terima', 'value' => $payment->posting_date->toDateString(), 'kind' => 'date'],
            ['label' => 'Pelanggan', 'value' => $payment->customer->name, 'kind' => 'strong'],
            ['label' => 'Dokumen sumber', 'value' => $invoice->number, 'kind' => 'mono'],
            ['label' => 'Diterima di', 'value' => "{$payment->account->code} {$payment->account->name}", 'kind' => 'text'],
            ['label' => 'Nomor referensi', 'value' => $payment->reference, 'kind' => 'mono'],
        ];
        if ($payment->amendedFrom) {
            $fields[] = ['label' => 'Revisi dari', 'value' => $payment->amendedFrom->number, 'kind' => 'mono'];
        }

        return [
            'docType' => DocumentPage::meta('customer_payment'),
            'document' => [
                'no' => $payment->number,
                'status' => $payment->status->value,
                'note' => $payment->notes,
                'fields' => $fields,
                'lines' => ['kind' => 'payment', 'rows' => [['description' => "Pelunasan {$invoice->number}", 'amount' => (float) $payment->amount]]],
                'totals' => [
                    ['label' => 'Total tagihan Faktur', 'amount' => (float) $invoice->total, 'tone' => 'muted'],
                    ['label' => 'Nilai diterima', 'amount' => (float) $payment->amount, 'tone' => 'strong'],
                ],
            ],
            'actions' => DocumentActions::for($user, $payment, fn (string $key) => route("customer_payment.{$key}", $payment, false)),
            'flow' => DocumentPage::flow($user, $payment),
            'impact' => DocumentPage::impact($payment),
            'audit' => DocumentPage::audit($payment),
        ];
    }

    /** @return array<string, mixed> */
    public function form(CustomerPayment $payment): array
    {
        $payment->load('salesInvoice');

        return [
            'payment' => [
                'number' => $payment->number,
                'sourceNo' => $payment->salesInvoice->number,
                'outstanding' => (float) $payment->salesInvoice->outstanding($payment->id),
                'posting_date' => $payment->posting_date->toDateString(),
                'account_id' => $payment->account_id,
                'amount' => $payment->amount,
                'reference' => $payment->reference ?? '',
                'notes' => $payment->notes ?? '',
            ],
            'accounts' => Account::whereIn('code', CustomerPayment::RECEIPT_ACCOUNTS)->orderBy('code')->get(['id', 'code', 'name']),
            'submitUrl' => route('customer_payment.update', $payment, false),
            'backUrl' => DocumentPage::href($payment),
        ];
    }
}
