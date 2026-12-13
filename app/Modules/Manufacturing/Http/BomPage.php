<?php

namespace App\Modules\Manufacturing\Http;

use App\Kernel\Decimal;
use App\Kernel\Document\DocumentActions;
use App\Kernel\Document\DocumentPage;
use App\Models\User;
use App\Modules\Inventory\Enums\ItemType;
use App\Modules\Inventory\Models\Item;
use App\Modules\Manufacturing\Models\Bom;
use App\Modules\Manufacturing\Models\BomItem;

class BomPage
{
    /** @return array<string, mixed> */
    public function index(): array
    {
        $boms = Bom::with('item.uom')->orderByDesc('posting_date')->orderByDesc('id')->get();

        return [
            'docType' => DocumentPage::meta('bom'),
            'createUrl' => route('bom.create', [], false),
            'createMethod' => 'get',
            'hint' => null,
            'documents' => $boms->map(fn (Bom $bom) => [
                'no' => $bom->number,
                'href' => DocumentPage::href($bom),
                'party' => $bom->item->name,
                'date' => $bom->posting_date->toDateString(),
                'sourceNo' => null,
                'value' => ['kind' => 'qty', 'qty' => (float) $bom->output_qty, 'unit' => $bom->item->uom->code],
                'status' => $bom->status->value,
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    public function show(Bom $bom, User $user): array
    {
        $bom->load(['item.uom', 'lines.item.uom']);

        return [
            'docType' => DocumentPage::meta('bom'),
            'document' => [
                'no' => $bom->number,
                'status' => $bom->status->value,
                'note' => $bom->notes,
                'fields' => [
                    ['label' => 'Nomor', 'value' => $bom->number, 'kind' => 'mono'],
                    ['label' => 'Tanggal posting', 'value' => $bom->posting_date->toDateString(), 'kind' => 'date'],
                    ['label' => 'Produk jadi', 'value' => $bom->item->name, 'kind' => 'strong'],
                    ['label' => 'Hasil per batch', 'value' => Decimal::plain($bom->output_qty).' '.$bom->item->uom->code, 'kind' => null],
                ],
                'lines' => [
                    'kind' => 'items',
                    'showBatch' => false,
                    'showDirection' => false,
                    'priceLabel' => null,
                    'rows' => $bom->lines->map(fn (BomItem $line) => [
                        'item' => $line->item->name,
                        'unit' => $line->item->uom->code,
                        'direction' => null,
                        'batch' => null,
                        'expiry' => null,
                        'qty' => (float) $line->qty,
                        'rate' => null,
                        'amount' => null,
                    ])->all(),
                ],
                'totals' => [],
            ],
            'actions' => DocumentActions::for($user, $bom, fn (string $key) => match ($key) {
                'next' => route('work_order.store_from_bom', $bom, false),
                default => route("bom.{$key}", $bom, false),
            }, except: ['amend']),
            'flow' => DocumentPage::flow($user, $bom),
            'impact' => DocumentPage::impact($bom),
            'audit' => DocumentPage::audit($bom),
        ];
    }

    /** @return array<string, mixed> */
    public function form(?Bom $bom = null): array
    {
        $bom?->load('lines');

        return [
            'bom' => $bom ? [
                'number' => $bom->number,
                'item_id' => $bom->item_id,
                'output_qty' => Decimal::plain($bom->output_qty),
                'posting_date' => $bom->posting_date->toDateString(),
                'notes' => $bom->notes ?? '',
                'lines' => $bom->lines->map(fn (BomItem $line) => [
                    'item_id' => $line->item_id,
                    'qty' => Decimal::plain($line->qty),
                ])->all(),
            ] : null,
            'submitUrl' => $bom ? route('bom.update', $bom, false) : route('bom.store', [], false),
            'backUrl' => $bom ? DocumentPage::href($bom) : route('bom.index', [], false),
            'today' => today()->toDateString(),
            'products' => Item::with('uom')->where('item_type', ItemType::FinishedGood->value)->where('is_active', true)->orderBy('code')->get()
                ->map(fn (Item $item) => ['id' => $item->id, 'code' => $item->code, 'name' => $item->name, 'unit' => $item->uom->code]),
            'components' => Item::with('uom')->whereIn('item_type', Bom::COMPONENT_TYPES)->where('is_active', true)->orderBy('code')->get()
                ->map(fn (Item $item) => ['id' => $item->id, 'code' => $item->code, 'name' => $item->name, 'unit' => $item->uom->code]),
        ];
    }
}
