<?php

namespace App\Modules\Sales\Actions;

use App\Kernel\Document\InvalidDocumentAction;
use App\Kernel\Enums\DocStatus;
use App\Models\User;
use App\Modules\Accounting\Models\Account;
use App\Modules\Sales\Models\CustomerPayment;
use App\Modules\Sales\Models\SalesInvoice;
use Illuminate\Support\Facades\DB;

/**
 * Draf berisi seluruh sisa tagihan, diterima di Bank. Keuangan bisa mengubah nilai dan akunnya sebelum difinalkan.
 */
class MakeCustomerPaymentFromSalesInvoice
{
    public function handle(SalesInvoice $invoice, User $user): CustomerPayment
    {
        return DB::transaction(function () use ($invoice, $user) {
            $invoice = SalesInvoice::lockForUpdate()->findOrFail($invoice->id);

            if ($invoice->status !== DocStatus::Submitted) {
                throw new InvalidDocumentAction("Penerimaan Kas hanya bisa dibuat dari Faktur final, sedangkan {$invoice->number} berstatus {$invoice->status->label()}.");
            }
            if ($reason = $invoice->nextBlockedReason()) {
                throw new InvalidDocumentAction($reason);
            }

            $payment = new CustomerPayment([
                'customer_id' => $invoice->customer_id,
                'account_id' => Account::where('code', '1102')->value('id'),
                'amount' => $invoice->outstanding(),
                'created_by' => $user->id,
            ]);
            $payment->source()->associate($invoice);
            $payment->save();

            return $payment;
        });
    }
}
