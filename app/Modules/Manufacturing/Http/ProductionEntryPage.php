<?php

namespace App\Modules\Manufacturing\Http;

use App\Kernel\Decimal;
use App\Kernel\Document\DocumentActions;
use App\Kernel\Document\DocumentPage;
use App\Models\User;
use App\Modules\Manufacturing\Models\ProductionEntry;
use App\Modules\Manufacturing\Models\ProductionEntryItem;

class ProductionEntryPage
{
    /** @return array<string, mixed> */
    public function index(): array
    {
        $entries = ProductionEntry::with(['item.uom', 'workOrder'])->orderByDesc('posting_date')->orderByDesc('id')->get();

        return [
            'docType' => DocumentPage::meta('production_entry'),
            'createUrl' => null,
            'createMethod' => 'get',
            'hint' => 'Hasil Produksi dibuat dari Perintah Produksi berstatus Final, lewat tombol Buat Hasil Produksi.',
            'documents' => $entries->map(fn (ProductionEntry $entry) => [
                'no' => $entry->number,
                'href' => DocumentPage::href($entry),
                'party' => $entry->item->name,
                'date' => $entry->posting_date->toDateString(),
                'sourceNo' => $entry->workOrder->number,
                'value' => ['kind' => 'qty', 'qty' => (float) $entry->qty, 'unit' => $entry->item->uom->code],
                'status' => $entry->status->value,
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    public function show(ProductionEntry $entry, User $user): array
    {
        $entry->load(['item.uom', 'workOrder', 'batch', 'lines.item.uom', 'amendedFrom']);

        $fields = [
            ['label' => 'Nomor', 'value' => $entry->number, 'kind' => 'mono'],
            ['label' => 'Tanggal produksi', 'value' => $entry->posting_date->toDateString(), 'kind' => 'date'],
            ['label' => 'Produk jadi', 'value' => $entry->item->name, 'kind' => 'strong'],
            ['label' => 'Dari Perintah', 'value' => $entry->workOrder->number, 'kind' => 'mono'],
            ['label' => 'Bets barang jadi', 'value' => $entry->batch_code, 'kind' => 'mono'],
            ['label' => 'Qty dihasilkan', 'value' => Decimal::plain($entry->qty).' '.$entry->item->uom->code, 'kind' => null],
        ];
        if ($entry->batch) {
            $fields[] = ['label' => 'Status bets', 'value' => $entry->batch->status->label(), 'kind' => 'strong'];
        }
        if ($entry->amendedFrom) {
            $fields[] = ['label' => 'Revisi dari', 'value' => $entry->amendedFrom->number, 'kind' => 'mono'];
        }

        return [
            'docType' => DocumentPage::meta('production_entry'),
            'document' => [
                'no' => $entry->number,
                'status' => $entry->status->value,
                'note' => $entry->notes,
                'fields' => $fields,
                'lines' => [
                    'kind' => 'items',
                    'showBatch' => false,
                    'showDirection' => true,
                    'priceLabel' => null,
                    'rows' => $entry->lines->map(fn (ProductionEntryItem $line) => [
                        'item' => $line->item->name,
                        'unit' => $line->item->uom->code,
                        'direction' => 'out',
                        'batch' => null,
                        'expiry' => null,
                        'qty' => (float) $line->qty,
                        'rate' => null,
                        'amount' => (float) $line->cost,
                    ])->all(),
                ],
                'totals' => [
                    ['label' => 'Total biaya bahan', 'amount' => (float) $entry->total_cost, 'tone' => 'strong'],
                ],
            ],
            'actions' => DocumentActions::for($user, $entry, fn (string $key) => match ($key) {
                'next' => route('quality_check.store', $entry, false),
                default => route("production_entry.{$key}", $entry, false),
            }),
            'flow' => DocumentPage::flow($user, $entry),
            'impact' => DocumentPage::impact($entry),
            'audit' => DocumentPage::audit($entry),
        ];
    }

    /** @return array<string, mixed> */
    public function form(ProductionEntry $entry): array
    {
        $entry->load('workOrder', 'item');

        return [
            'entry' => [
                'number' => $entry->number,
                'sourceNo' => $entry->workOrder->number,
                'product' => $entry->item->name,
                'posting_date' => $entry->posting_date->toDateString(),
                'batch_code' => $entry->batch_code,
                'notes' => $entry->notes ?? '',
            ],
            'submitUrl' => route('production_entry.update', $entry, false),
            'backUrl' => route('production_entry.show', $entry, false),
        ];
    }
}
