<?php

namespace App\Modules\Purchasing\Actions;

use App\Kernel\Document\InvalidDocumentAction;
use App\Kernel\Enums\DocStatus;
use App\Models\User;
use App\Modules\Accounting\Models\Account;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Purchasing\Models\SupplierPayment;
use Illuminate\Support\Facades\DB;

/**
 * Draf berisi seluruh sisa tagihan, dibayar dari Bank. Keuangan bisa mengubah nilai dan akunnya sebelum difinalkan.
 */
class MakeSupplierPaymentFromPurchaseInvoice
{
    public function handle(PurchaseInvoice $invoice, User $user): SupplierPayment
    {
        return DB::transaction(function () use ($invoice, $user) {
            $invoice = PurchaseInvoice::lockForUpdate()->findOrFail($invoice->id);

            if ($invoice->status !== DocStatus::Submitted) {
                throw new InvalidDocumentAction("Pembayaran Pemasok hanya bisa dibuat dari Tagihan final, sedangkan {$invoice->number} berstatus {$invoice->status->label()}.");
            }
            if ($reason = $invoice->nextBlockedReason()) {
                throw new InvalidDocumentAction($reason);
            }

            $payment = new SupplierPayment([
                'supplier_id' => $invoice->supplier_id,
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
