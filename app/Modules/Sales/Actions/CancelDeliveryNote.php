<?php

namespace App\Modules\Sales\Actions;

use App\Kernel\Document\DocumentLifecycle;
use App\Kernel\GeneralLedger\GeneralLedger;
use App\Kernel\StockLedger\StockLedger;
use App\Models\User;
use App\Modules\Sales\Models\DeliveryNote;

class CancelDeliveryNote
{
    public function __construct(
        private DocumentLifecycle $lifecycle,
        private StockLedger $stock,
        private GeneralLedger $ledger,
    ) {}

    public function handle(DeliveryNote $note, User $user): DeliveryNote
    {
        return $this->lifecycle->cancel($note, $user, function (DeliveryNote $note) {
            $voucher = $note->voucher(today());
            $this->stock->reverse($voucher);

            // Barang berbiaya nol tidak menghasilkan jurnal saat difinalkan.
            if ($this->ledger->has($voucher)) {
                $this->ledger->reverse($voucher);
            }
        });
    }
}
