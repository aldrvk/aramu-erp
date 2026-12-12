<?php

namespace App\Modules\Manufacturing\Actions;

use App\Kernel\Document\InvalidDocumentAction;
use App\Modules\Manufacturing\Models\Bom;
use Illuminate\Support\Facades\DB;

class UpdateBom
{
    /** @param array{item_id: int|string, output_qty: string|int, posting_date: string, notes?: string|null, lines: list<array{item_id: int|string, qty: string|int}>} $data */
    public function handle(Bom $bom, array $data): Bom
    {
        if (! $bom->status->isEditable()) {
            throw new InvalidDocumentAction("{$bom->number} sudah {$bom->status->label()} dan tidak bisa diubah.");
        }

        return DB::transaction(function () use ($bom, $data) {
            $bom->fill([
                'item_id' => (int) $data['item_id'],
                'output_qty' => bcadd((string) $data['output_qty'], '0', 4),
                'posting_date' => $data['posting_date'],
                'notes' => $data['notes'] ?? null,
            ])->save();

            $bom->lines()->delete();
            foreach ($data['lines'] as $line) {
                $bom->lines()->create([
                    'item_id' => (int) $line['item_id'],
                    'qty' => bcadd((string) $line['qty'], '0', 4),
                ]);
            }

            return $bom;
        });
    }
}
