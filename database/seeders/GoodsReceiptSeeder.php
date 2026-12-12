<?php

namespace Database\Seeders;

use App\Kernel\Enums\DocStatus;
use App\Models\User;
use App\Modules\Purchasing\Actions\MakeGoodsReceiptFromPurchaseOrder;
use App\Modules\Purchasing\Actions\SubmitGoodsReceipt;
use App\Modules\Purchasing\Actions\UpdateGoodsReceipt;
use App\Modules\Purchasing\Models\PurchaseOrder;
use Illuminate\Database\Seeder;

class GoodsReceiptSeeder extends Seeder
{
    public function run(
        MakeGoodsReceiptFromPurchaseOrder $make,
        UpdateGoodsReceipt $update,
        SubmitGoodsReceipt $submit,
    ): void {
        $warehouse = User::where('email', 'demo.gudang@aramu.test')->firstOrFail();
        $po = PurchaseOrder::where('status', DocStatus::Submitted)->orderBy('id')->firstOrFail();

        $receipt = $make->handle($po, $warehouse);
        $update->handle($receipt, [
            'posting_date' => '2026-11-06',
            'notes' => 'Diterima lengkap di gudang bahan baku.',
            'lines' => $receipt->lines->values()->map(fn ($line, int $index) => [
                'id' => $line->id,
                'batch_code' => sprintf('B-PO1-%02d', $index + 1),
                'expiry_date' => '2027-11-06',
                'qty' => $line->qty,
            ])->all(),
        ]);

        $submit->handle($receipt, $warehouse);
    }
}
