<?php

namespace App\Modules\Manufacturing\Actions;

use App\Kernel\Document\InvalidDocumentAction;
use App\Modules\Manufacturing\Models\WorkOrder;

class UpdateWorkOrder
{
    /** @param array{posting_date: string, qty: string|int, notes?: string|null} $data */
    public function handle(WorkOrder $order, array $data): WorkOrder
    {
        if (! $order->status->isEditable()) {
            throw new InvalidDocumentAction("{$order->number} sudah {$order->status->label()} dan tidak bisa diubah.");
        }

        $order->fill([
            'posting_date' => $data['posting_date'],
            'qty' => bcadd((string) $data['qty'], '0', 4),
            'notes' => $data['notes'] ?? null,
        ])->save();

        return $order;
    }
}
