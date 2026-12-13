<?php

namespace App\Modules\Manufacturing\Actions;

use App\Models\User;
use App\Modules\Manufacturing\Models\Bom;
use Illuminate\Support\Facades\DB;

class CreateBom
{
    /** @param array{item_id: int|string, output_qty: string|int, posting_date: string, notes?: string|null, lines: list<array{item_id: int|string, qty: string|int}>} $data */
    public function handle(array $data, User $user): Bom
    {
        return DB::transaction(function () use ($data, $user) {
            $bom = Bom::create([
                'item_id' => (int) $data['item_id'],
                'output_qty' => bcadd((string) $data['output_qty'], '0', 4),
                'posting_date' => $data['posting_date'],
                'notes' => $data['notes'] ?? null,
                'created_by' => $user->id,
            ]);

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
