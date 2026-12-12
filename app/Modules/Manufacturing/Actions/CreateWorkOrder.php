<?php

namespace App\Modules\Manufacturing\Actions;

use App\Kernel\Document\InvalidDocumentAction;
use App\Kernel\Enums\DocStatus;
use App\Models\User;
use App\Modules\Manufacturing\Models\Bom;
use App\Modules\Manufacturing\Models\WorkOrder;
use Illuminate\Support\Facades\DB;

/**
 * Membuat Perintah Produksi dari BoM final terbaru untuk produk yang dipilih.
 */
class CreateWorkOrder
{
    /** @param array{item_id: int|string, bom_id?: int|string|null, qty: string|int, posting_date: string, notes?: string|null} $data */
    public function handle(array $data, User $user): WorkOrder
    {
        return DB::transaction(function () use ($data, $user) {
            $itemId = (int) $data['item_id'];

            $bom = ! empty($data['bom_id'])
                ? Bom::lockForUpdate()->findOrFail((int) $data['bom_id'])
                : Bom::where('item_id', $itemId)
                    ->where('status', DocStatus::Submitted)
                    ->orderByDesc('submitted_at')
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();

            if (! $bom) {
                throw new InvalidDocumentAction('Produk ini belum punya BoM berstatus Final.');
            }
            if ($bom->status !== DocStatus::Submitted) {
                throw new InvalidDocumentAction("{$bom->number} berstatus {$bom->status->label()}. Perintah Produksi hanya bisa memakai BoM final.");
            }

            $order = new WorkOrder([
                'item_id' => $bom->item_id,
                'qty' => bcadd((string) $data['qty'], '0', 4),
                'posting_date' => $data['posting_date'],
                'notes' => $data['notes'] ?? null,
                'created_by' => $user->id,
            ]);
            $order->source()->associate($bom);
            $order->save();

            return $order;
        });
    }
}
