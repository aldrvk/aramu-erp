<?php

namespace App\Modules\Purchasing\Actions;

use App\Kernel\Document\InvalidDocumentAction;
use App\Modules\Purchasing\Models\GoodsReceipt;
use Illuminate\Support\Facades\DB;

/**
 * Barang dan harga mengikuti Purchase Order. Yang bisa diubah hanya tanggal, catatan,
 * qty per baris, kode bets, tanggal kedaluwarsa, dan baris yang tidak ikut diterima kali ini.
 */
class UpdateGoodsReceipt
{
    public function __construct(private GuardGoodsReceiptQty $guard) {}

    /** @param array{posting_date: string, notes?: string|null, lines: list<array{id: int|string, qty: string|int, batch_code: string, expiry_date?: string|null}>} $data */
    public function handle(GoodsReceipt $receipt, array $data): GoodsReceipt
    {
        if (! $receipt->status->isEditable()) {
            throw new InvalidDocumentAction("{$receipt->number} sudah {$receipt->status->label()} dan tidak bisa diubah.");
        }

        return DB::transaction(function () use ($receipt, $data) {
            $receipt->fill(['posting_date' => $data['posting_date'], 'notes' => $data['notes'] ?? null])->save();

            $rows = collect($data['lines'])->keyBy(fn (array $line) => (int) $line['id']);
            $receipt->lines()->whereNotIn('id', $rows->keys())->delete();

            foreach ($receipt->lines()->get() as $line) {
                $row = $rows[$line->id];
                $line->update([
                    'qty' => bcadd((string) $row['qty'], '0', 4),
                    'batch_code' => trim($row['batch_code']),
                    'expiry_date' => ($row['expiry_date'] ?? '') !== '' ? $row['expiry_date'] : null,
                ]);
            }

            $this->guard->handle($receipt);

            return $receipt;
        });
    }
}
