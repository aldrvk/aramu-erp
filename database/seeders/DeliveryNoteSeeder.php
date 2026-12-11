<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Sales\Actions\MakeDeliveryNoteFromSalesOrder;
use App\Modules\Sales\Actions\SubmitDeliveryNote;
use App\Modules\Sales\Actions\UpdateDeliveryNote;
use App\Modules\Sales\Models\SalesOrder;
use Illuminate\Database\Seeder;

/**
 * Pengiriman simulasi untuk dua SO final, lewat Action yang sama dengan aplikasi.
 * FEFO pada SO kedua mengambil 40 dari WJR-260910-A lalu 80 dari WJR-261015-B.
 */
class DeliveryNoteSeeder extends Seeder
{
    /** nomor SO => tanggal kirim */
    private const DELIVERIES = [
        'SO-2026-00001' => '2026-11-11',
        'SO-2026-00002' => '2026-11-20',
    ];

    public function run(MakeDeliveryNoteFromSalesOrder $make, UpdateDeliveryNote $update, SubmitDeliveryNote $submit): void
    {
        $user = User::where('email', 'demo.gudang@aramu.test')->firstOrFail();

        foreach (self::DELIVERIES as $number => $date) {
            $note = $make->handle(SalesOrder::where('number', $number)->firstOrFail(), $user);
            $update->handle($note, [
                'posting_date' => $date,
                'lines' => $note->lines->map(fn ($line) => ['id' => $line->id, 'qty' => $line->qty])->all(),
            ]);
            $submit->handle($note, $user);
        }
    }
}
