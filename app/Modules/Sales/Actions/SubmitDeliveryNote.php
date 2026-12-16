<?php

namespace App\Modules\Sales\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Kernel\GeneralLedger\GeneralLedger;
use App\Kernel\StockLedger\StockLedger;
use App\Models\User;
use App\Modules\Sales\Models\DeliveryNote;

/**
 * Barang keluar dari gudang bawaan item dengan FEFO, lalu jurnal HPP senilai biaya moving average.
 */
class SubmitDeliveryNote
{
    public function __construct(
        private DocumentLifecycle $lifecycle,
        private GuardDeliveryNoteQty $guard,
        private StockLedger $stock,
        private GeneralLedger $ledger,
    ) {}

    public function handle(DeliveryNote $note, User $user): DeliveryNote
    {
        return $this->lifecycle->submit($note, $user, function (DeliveryNote $note) {
            $this->guard->handle($note);
            $voucher = $note->voucher();
            $cost = '0';

            foreach ($note->lines()->with('item.defaultWarehouse')->get() as $line) {
                $warehouse = $note->warehouse ?? $line->item->defaultWarehouse;
                foreach ($this->stock->issueFefo($voucher, $line->item, $warehouse, $line->qty) as $pick) {
                    $cost = bcadd($cost, $pick['value'], 2);
                }
            }

            if (bccomp($cost, '0', 2) > 0) {
                $this->ledger->post($voucher, [['5101', $cost, 0], ['1302', 0, $cost]]);
            }
        });
    }
}
