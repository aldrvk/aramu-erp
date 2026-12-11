<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Sales\Actions\MakeCustomerPaymentFromSalesInvoice;
use App\Modules\Sales\Actions\UpdateCustomerPayment;
use App\Modules\Sales\Models\SalesInvoice;
use Illuminate\Database\Seeder;

/**
 * Pelunasan INV-2026-00001 masih draf, supaya demo bisa memperlihatkan finalisasi dan status Lunas.
 */
class CustomerPaymentSeeder extends Seeder
{
    public function run(MakeCustomerPaymentFromSalesInvoice $make, UpdateCustomerPayment $update): void
    {
        $user = User::where('email', 'demo.keuangan@aramu.test')->firstOrFail();
        $payment = $make->handle(SalesInvoice::where('number', 'INV-2026-00001')->firstOrFail(), $user);

        $update->handle($payment, [
            'posting_date' => '2026-11-23',
            'account_id' => $payment->account_id,
            'amount' => $payment->amount,
            'reference' => 'TRF-20261123-0457',
        ]);
    }
}
