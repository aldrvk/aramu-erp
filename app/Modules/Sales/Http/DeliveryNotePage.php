<?php

namespace App\Modules\Sales\Http;

use App\Kernel\Document\DocumentActions;
use App\Kernel\Document\DocumentPage;
use App\Kernel\Enums\DocStatus;
use App\Kernel\StockLedger\StockBalance;
use App\Kernel\StockLedger\StockLedgerEntry;
use App\Models\User;
use App\Modules\Sales\Models\DeliveryNote;
use App\Modules\Sales\Models\DeliveryNoteItem;

/**
 * Props Inertia untuk halaman Surat Jalan. Daftar dan detail memakai halaman dokumen bersama.
 */
class DeliveryNotePage
{
    /** @return array<string, mixed> */
    public function index(): array
    {
        $notes = DeliveryNote::with(['customer', 'salesOrder', 'lines.item.uom'])
            ->orderByDesc('posting_date')->orderByDesc('id')->get();

        return [
            'docType' => DocumentPage::meta('delivery_note'),
            'createUrl' => null,
            'createMethod' => 'post',
            'hint' => 'Dibuat dari Sales Order yang sudah final lewat tombol "Buat Surat Jalan" di dokumen sumber.',
            'documents' => $notes->map(fn (DeliveryNote $note) => [
                'no' => $note->number,
                'href' => DocumentPage::href($note),
                'party' => $note->customer->name,
                'date' => $note->posting_date->toDateString(),
                'sourceNo' => $note->salesOrder->number,
                'value' => $note->lines->count() === 1
                    ? ['kind' => 'qty', 'qty' => (float) $note->lines[0]->qty, 'unit' => $note->lines[0]->item->uom->code]
                    : ['kind' => 'text', 'text' => "{$note->lines->count()} barang"],
                'status' => $note->status->value,
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    public function show(DeliveryNote $note, User $user): array
    {
        $note->load(['customer', 'salesOrder', 'amendedFrom', 'lines.item.uom', 'lines.item.defaultWarehouse']);

        $fields = [
            ['label' => 'Nomor', 'value' => $note->number, 'kind' => 'mono'],
            ['label' => 'Tanggal posting', 'value' => $note->posting_date->toDateString(), 'kind' => 'date'],
            ['label' => 'Pelanggan', 'value' => $note->customer->name, 'kind' => 'strong'],
            ['label' => 'Dokumen sumber', 'value' => $note->salesOrder->number, 'kind' => 'mono'],
        ];
        if ($note->amendedFrom) {
            $fields[] = ['label' => 'Revisi dari', 'value' => $note->amendedFrom->number, 'kind' => 'mono'];
        }

        $rows = $note->status === DocStatus::Draft ? $this->draftRows($note) : $this->postedRows($note);

        return [
            'docType' => DocumentPage::meta('delivery_note'),
            'document' => [
                'no' => $note->number,
                'status' => $note->status->value,
                'note' => $note->status === DocStatus::Draft
                    ? 'Bets dipilih otomatis dengan FEFO saat difinalkan. Biaya di bawah adalah perkiraan dari biaya rata-rata saat ini.'
                    : $note->notes,
                'fields' => $fields,
                'lines' => ['kind' => 'items', 'showBatch' => true, 'showDirection' => false, 'priceLabel' => 'Biaya rata-rata', 'rows' => $rows],
                'totals' => [['label' => 'Nilai persediaan', 'amount' => array_sum(array_column($rows, 'amount')), 'tone' => 'strong']],
            ],
            'actions' => DocumentActions::for($user, $note, fn (string $key) => $key === 'next'
                ? route('sales_invoice.store', $note, false)
                : route("delivery_note.{$key}", $note, false)),
            'flow' => DocumentPage::flow($user, $note),
            'impact' => DocumentPage::impact($note),
            'audit' => DocumentPage::audit($note),
        ];
    }

    /** @return array<string, mixed> */
    public function form(DeliveryNote $note): array
    {
        $note->load(['salesOrder.lines', 'lines.item.uom']);
        $remaining = $note->salesOrder->remainingQty($note->id);

        return [
            'note' => [
                'number' => $note->number,
                'sourceNo' => $note->salesOrder->number,
                'posting_date' => $note->posting_date->toDateString(),
                'notes' => $note->notes ?? '',
                'lines' => $note->lines->map(fn (DeliveryNoteItem $line) => [
                    'id' => $line->id,
                    'item' => "{$line->item->code} · {$line->item->name}",
                    'unit' => $line->item->uom->code,
                    'remaining' => (float) ($remaining[$line->sales_order_item_id] ?? 0),
                    'qty' => $line->qty,
                ])->all(),
            ],
            'submitUrl' => route('delivery_note.update', $note, false),
            'backUrl' => DocumentPage::href($note),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function draftRows(DeliveryNote $note): array
    {
        return $note->lines->map(function (DeliveryNoteItem $line) {
            $balances = StockBalance::where('item_id', $line->item_id)->where('warehouse_id', $line->item->default_warehouse_id)->get();
            $qty = $balances->reduce(fn (string $sum, StockBalance $b) => bcadd($sum, $b->qty, 4), '0');
            $value = $balances->reduce(fn (string $sum, StockBalance $b) => bcadd($sum, $b->value, 2), '0');
            $rate = bccomp($qty, '0', 4) > 0 ? bcdiv($value, $qty, 2) : '0';

            return $this->row($line->item->name, $line->item->uom->code, null, null, $line->qty, $rate, bcmul($line->qty, $rate, 2));
        })->all();
    }

    /** @return list<array<string, mixed>> */
    private function postedRows(DeliveryNote $note): array
    {
        return StockLedgerEntry::with(['item.uom', 'batch'])
            ->where('voucher_type', 'delivery_note')->where('voucher_number', $note->number)
            ->where('is_reversal', false)->orderBy('id')->get()
            ->map(function (StockLedgerEntry $entry) {
                $qty = ltrim($entry->qty, '-');
                $amount = ltrim($entry->value, '-');

                return $this->row($entry->item->name, $entry->item->uom->code, $entry->batch->code, $entry->batch->expiry_date?->toDateString(), $qty, bcdiv($amount, $qty, 2), $amount);
            })->all();
    }

    /** @return array<string, mixed> */
    private function row(string $item, string $unit, ?string $batch, ?string $expiry, string $qty, string $rate, string $amount): array
    {
        return [
            'item' => $item,
            'unit' => $unit,
            'direction' => null,
            'batch' => $batch,
            'expiry' => $expiry,
            'qty' => (float) $qty,
            'rate' => (float) $rate,
            'amount' => (float) $amount,
        ];
    }
}
