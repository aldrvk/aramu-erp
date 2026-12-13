<?php

namespace App\Modules\Manufacturing\Http;

use App\Kernel\Document\DocumentActions;
use App\Kernel\Document\DocumentPage;
use App\Models\User;
use App\Modules\Manufacturing\Models\QualityCheck;

class QualityCheckPage
{
    /** @return array<string, mixed> */
    public function index(): array
    {
        $checks = QualityCheck::with(['item', 'productionEntry', 'batch'])->orderByDesc('posting_date')->orderByDesc('id')->get();

        return [
            'docType' => DocumentPage::meta('quality_check'),
            'createUrl' => null,
            'createMethod' => 'get',
            'hint' => 'Pemeriksaan QC dibuat dari Hasil Produksi berstatus Final, lewat tombol Buat Pemeriksaan QC.',
            'documents' => $checks->map(fn (QualityCheck $qc) => [
                'no' => $qc->number,
                'href' => DocumentPage::href($qc),
                'party' => $qc->item->name,
                'date' => $qc->posting_date->toDateString(),
                'sourceNo' => $qc->productionEntry->number,
                'value' => ['kind' => 'text', 'text' => $qc->result === QualityCheck::PASSED ? 'Lolos' : 'Gagal'],
                'status' => $qc->status->value,
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    public function show(QualityCheck $qc, User $user): array
    {
        $qc->load(['item', 'productionEntry', 'batch', 'amendedFrom']);

        $fields = [
            ['label' => 'Nomor', 'value' => $qc->number, 'kind' => 'mono'],
            ['label' => 'Tanggal pemeriksaan', 'value' => $qc->posting_date->toDateString(), 'kind' => 'date'],
            ['label' => 'Produk jadi', 'value' => $qc->item->name, 'kind' => 'strong'],
            ['label' => 'Dari Hasil Produksi', 'value' => $qc->productionEntry->number, 'kind' => 'mono'],
            ['label' => 'Bets diperiksa', 'value' => $qc->batch->code, 'kind' => 'mono'],
            ['label' => 'Hasil QC', 'value' => $qc->result === QualityCheck::PASSED ? 'Lolos' : 'Gagal', 'kind' => 'strong'],
            ['label' => 'Status bets', 'value' => $qc->batch->status->label(), 'kind' => 'strong'],
        ];
        if ($qc->amendedFrom) {
            $fields[] = ['label' => 'Revisi dari', 'value' => $qc->amendedFrom->number, 'kind' => 'mono'];
        }

        return [
            'docType' => DocumentPage::meta('quality_check'),
            'document' => [
                'no' => $qc->number,
                'status' => $qc->status->value,
                'note' => $qc->notes,
                'fields' => $fields,
                'lines' => [
                    'kind' => 'checks',
                    'rows' => [
                        [
                            'parameter' => 'Mutu & kemasan bets',
                            'standard' => 'Sesuai spesifikasi produksi',
                            'result' => $qc->result === QualityCheck::PASSED ? 'Lolos' : 'Gagal',
                        ],
                    ],
                ],
                'totals' => [],
            ],
            'actions' => DocumentActions::for($user, $qc, fn (string $key) => route("quality_check.{$key}", $qc, false)),
            'flow' => DocumentPage::flow($user, $qc),
            'impact' => DocumentPage::impact($qc),
            'audit' => DocumentPage::audit($qc),
        ];
    }

    /** @return array<string, mixed> */
    public function form(QualityCheck $qc): array
    {
        $qc->load(['productionEntry', 'batch', 'item']);

        return [
            'check' => [
                'number' => $qc->number,
                'sourceNo' => $qc->productionEntry->number,
                'product' => $qc->item->name,
                'batchCode' => $qc->batch->code,
                'posting_date' => $qc->posting_date->toDateString(),
                'result' => $qc->result,
                'notes' => $qc->notes ?? '',
            ],
            'submitUrl' => route('quality_check.update', $qc, false),
            'backUrl' => route('quality_check.show', $qc, false),
        ];
    }
}
