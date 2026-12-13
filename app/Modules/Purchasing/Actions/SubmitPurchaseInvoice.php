<?php

namespace App\Modules\Purchasing\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Kernel\GeneralLedger\GeneralLedger;
use App\Models\User;
use App\Modules\Purchasing\Models\PurchaseInvoice;

/**
 * Dr Barang Diterima Belum Ditagih (2102) senilai DPP, Dr PPN Masukan (1401), Cr Hutang Usaha (2101) senilai total.
 */
class SubmitPurchaseInvoice
{
    public function __construct(
        private DocumentLifecycle $lifecycle,
        private GuardPurchaseInvoiceSource $guard,
        private GeneralLedger $ledger,
    ) {}

    public function handle(PurchaseInvoice $invoice, User $user): PurchaseInvoice
    {
        return $this->lifecycle->submit($invoice, $user, function (PurchaseInvoice $invoice) {
            $this->guard->handle($invoice);

            $lines = [['2102', $invoice->subtotal, 0]];
            if (bccomp($invoice->tax, '0', 2) > 0) {
                $lines[] = ['1401', $invoice->tax, 0];
            }
            $lines[] = ['2101', 0, $invoice->total];

            $this->ledger->post($invoice->voucher(), $lines);
        });
    }
}
