<?php

namespace App\Modules\Sales\Actions;

use App\Kernel\Document\InvalidDocumentAction;
use App\Modules\Sales\Models\DeliveryNote;
use Illuminate\Support\Facades\DB;

/**
 * Barang mengikuti Sales Order. Yang bisa diubah hanya tanggal, catatan, qty per baris,
 * dan baris yang tidak ikut dikirim kali ini.
 */
class UpdateDeliveryNote
{
    public function __construct(private GuardDeliveryNoteQty $guard) {}

    /** @param array{posting_date: string, notes?: string|null, lines: list<array{id: int|string, qty: string|int}>} $data */
    public function handle(DeliveryNote $note, array $data): DeliveryNote
    {
        if (! $note->status->isEditable()) {
            throw new InvalidDocumentAction("{$note->number} sudah {$note->status->label()} dan tidak bisa diubah.");
        }

        return DB::transaction(function () use ($note, $data) {
            $note->fill(['posting_date' => $data['posting_date'], 'notes' => $data['notes'] ?? null])->save();

            $qty = collect($data['lines'])->mapWithKeys(fn (array $line) => [(int) $line['id'] => bcadd((string) $line['qty'], '0', 4)]);
            $note->lines()->whereNotIn('id', $qty->keys())->delete();

            foreach ($note->lines()->get() as $line) {
                $line->update(['qty' => $qty[$line->id]]);
            }

            $this->guard->handle($note);

            return $note;
        });
    }
}
