<?php

namespace App\Modules\Purchasing\Http;

use App\Kernel\Document\DocumentActions;
use App\Kernel\Document\DocumentPage;
use App\Models\User;
use App\Modules\Accounting\Models\Account;
use App\Modules\Purchasing\Models\SupplierPayment;

class SupplierPaymentPage
{
    /** @return array<string, mixed> */
    public function index(): array
    {
        $payments = SupplierPayment::with(['supplier', 'purchaseInvoice'])->orderByDesc('posting_date')->orderByDesc('id')->get();

        return [
            'docType' => DocumentPage::meta('supplier_payment'),
            'createUrl' => null,
            'createMethod' => 'get',
            'hint' => 'Pembayaran Pemasok dibuat dari Tagihan Pemasok berstatus Final, lewat tombol Buat Pembayaran Pemasok.',
            'documents' => $payments->map(fn (SupplierPayment $payment) => [
                'no' => $payment->number,
                'href' => DocumentPage::href($payment),
                'party' => $payment->supplier->name,
                'date' => $payment->posting_date->toDateString(),
                'sourceNo' => $payment->purchaseInvoice->number,
                'value' => ['kind' => 'money', 'amount' => (float) $payment->amount],
                'status' => $payment->status->value,
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    public function show(SupplierPayment $payment, User $user): array
    {
        $payment->load(['supplier', 'account', 'purchaseInvoice', 'amendedFrom']);

        $fields = [
            ['label' => 'Nomor', 'value' => $payment->number, 'kind' => 'mono'],
            ['label' => 'Tanggal bayar', 'value' => $payment->posting_date->toDateString(), 'kind' => 'date'],
            ['label' => 'Pemasok', 'value' => $payment->supplier->name, 'kind' => 'strong'],
            ['label' => 'Untuk Tagihan', 'value' => $payment->purchaseInvoice->number, 'kind' => 'mono'],
            ['label' => 'Dibayar dari', 'value' => "{$payment->account->code} {$payment->account->name}", 'kind' => null],
        ];
        if ($payment->reference) {
            $fields[] = ['label' => 'Referensi', 'value' => $payment->reference, 'kind' => 'mono'];
        }
        if ($payment->amendedFrom) {
            $fields[] = ['label' => 'Revisi dari', 'value' => $payment->amendedFrom->number, 'kind' => 'mono'];
        }

        return [
            'docType' => DocumentPage::meta('supplier_payment'),
            'document' => [
                'no' => $payment->number,
                'status' => $payment->status->value,
                'note' => $payment->notes,
                'fields' => $fields,
                'lines' => [
                    'kind' => 'summary',
                    'rows' => [
                        ['label' => 'Pelunasan Tagihan', 'amount' => (float) $payment->amount, 'mono' => $payment->purchaseInvoice->number],
                    ],
                ],
                'totals' => [
                    ['label' => 'Total dibayar', 'amount' => (float) $payment->amount, 'tone' => 'strong'],
                ],
            ],
            'actions' => DocumentActions::for($user, $payment, fn (string $key) => route("supplier_payment.{$key}", $payment, false)),
            'flow' => DocumentPage::flow($user, $payment),
            'impact' => DocumentPage::impact($payment),
            'audit' => DocumentPage::audit($payment),
        ];
    }

    /** @return array<string, mixed> */
    public function form(SupplierPayment $payment): array
    {
        $payment->load('purchaseInvoice');

        return [
            'payment' => [
                'number' => $payment->number,
                'sourceNo' => $payment->purchaseInvoice->number,
                'outstanding' => (float) $payment->purchaseInvoice->outstanding($payment->id),
                'posting_date' => $payment->posting_date->toDateString(),
                'account_id' => $payment->account_id,
                'amount' => $payment->amount,
                'reference' => $payment->reference ?? '',
                'notes' => $payment->notes ?? '',
            ],
            'accounts' => Account::whereIn('code', SupplierPayment::PAYMENT_ACCOUNTS)
                ->orderBy('code')
                ->get(['id', 'code', 'name']),
            'submitUrl' => route('supplier_payment.update', $payment, false),
            'backUrl' => route('supplier_payment.show', $payment, false),
        ];
    }
}
