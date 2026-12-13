<?php

namespace Database\Seeders;

use App\Kernel\Enums\DocStatus;
use App\Models\User;
use App\Modules\Purchasing\Actions\MakeSupplierPaymentFromPurchaseInvoice;
use App\Modules\Purchasing\Actions\SubmitSupplierPayment;
use App\Modules\Purchasing\Actions\UpdateSupplierPayment;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use Illuminate\Database\Seeder;

class SupplierPaymentSeeder extends Seeder
{
    public function run(
        MakeSupplierPaymentFromPurchaseInvoice $make,
        UpdateSupplierPayment $update,
        SubmitSupplierPayment $submit,
    ): void {
        $finance = User::where('email', 'demo.keuangan@aramu.test')->firstOrFail();
        $invoice = PurchaseInvoice::where('status', DocStatus::Submitted)->orderBy('id')->firstOrFail();

        $payment = $make->handle($invoice, $finance);
        $update->handle($payment, [
            'posting_date' => '2026-11-09',
            'account_id' => $payment->account_id,
            'amount' => '1000000.00',
            'reference' => 'TRF-PO1-001',
            'notes' => 'Pembayaran sebagian tahap pertama.',
        ]);

        $submit->handle($payment, $finance);
    }
}
