<?php

namespace App\Modules\Sales\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Kernel\GeneralLedger\GeneralLedger;
use App\Models\User;
use App\Modules\Sales\Models\SalesInvoice;

/**
 * Dr Piutang Usaha senilai total, Cr Penjualan senilai DPP, Cr PPN Keluaran.
 */
class SubmitSalesInvoice
{
    public function __construct(
        private DocumentLifecycle $lifecycle,
        private GuardSalesInvoiceSource $guard,
        private GeneralLedger $ledger,
    ) {}

    public function handle(SalesInvoice $invoice, User $user): SalesInvoice
    {
        return $this->lifecycle->submit($invoice, $user, function (SalesInvoice $invoice) {
            $this->guard->handle($invoice);

            $lines = [['1201', $invoice->total, 0], ['4101', 0, $invoice->subtotal]];
            if (bccomp($invoice->tax, '0', 2) > 0) {
                $lines[] = ['2201', 0, $invoice->tax];
            }

            $this->ledger->post($invoice->voucher(), $lines);
        });
    }
}
