<?php

namespace Database\Seeders;

use App\Kernel\Enums\DocStatus;
use App\Models\User;
use App\Modules\Purchasing\Actions\MakePurchaseInvoiceFromGoodsReceipt;
use App\Modules\Purchasing\Actions\SubmitPurchaseInvoice;
use App\Modules\Purchasing\Actions\UpdatePurchaseInvoice;
use App\Modules\Purchasing\Models\GoodsReceipt;
use Illuminate\Database\Seeder;

class PurchaseInvoiceSeeder extends Seeder
{
    public function run(
        MakePurchaseInvoiceFromGoodsReceipt $make,
        UpdatePurchaseInvoice $update,
        SubmitPurchaseInvoice $submit,
    ): void {
        $finance = User::where('email', 'demo.keuangan@aramu.test')->firstOrFail();
        $receipt = GoodsReceipt::where('status', DocStatus::Submitted)->orderBy('id')->firstOrFail();

        $invoice = $make->handle($receipt, $finance);
        $update->handle($invoice, [
            'posting_date' => '2026-11-07',
            'notes' => 'Tagihan sesuai penerimaan barang.',
        ]);

        $submit->handle($invoice, $finance);
    }
}
