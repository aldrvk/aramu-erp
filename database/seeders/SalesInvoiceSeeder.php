<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Sales\Actions\MakeSalesInvoiceFromDeliveryNote;
use App\Modules\Sales\Actions\SubmitSalesInvoice;
use App\Modules\Sales\Actions\UpdateSalesInvoice;
use App\Modules\Sales\Models\DeliveryNote;
use Illuminate\Database\Seeder;

/**
 * Faktur pertama final, faktur kedua masih draf menunggu Keuangan.
 */
class SalesInvoiceSeeder extends Seeder
{
    /** nomor Surat Jalan => [tanggal faktur, final?] */
    private const INVOICES = [
        'DN-2026-00001' => ['2026-11-12', true],
        'DN-2026-00002' => ['2026-11-21', false],
    ];

    public function run(MakeSalesInvoiceFromDeliveryNote $make, UpdateSalesInvoice $update, SubmitSalesInvoice $submit): void
    {
        $user = User::where('email', 'demo.keuangan@aramu.test')->firstOrFail();

        foreach (self::INVOICES as $number => [$date, $final]) {
            $invoice = $update->handle($make->handle(DeliveryNote::where('number', $number)->firstOrFail(), $user), ['posting_date' => $date]);

            if ($final) {
                $submit->handle($invoice, $user);
            }
        }
    }
}
