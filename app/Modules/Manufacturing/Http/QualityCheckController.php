<?php

namespace App\Modules\Manufacturing\Http;

use App\Http\Controllers\Controller;
use App\Modules\Manufacturing\Actions\AmendQualityCheck;
use App\Modules\Manufacturing\Actions\CancelQualityCheck;
use App\Modules\Manufacturing\Actions\MakeQualityCheckFromProductionEntry;
use App\Modules\Manufacturing\Actions\SubmitQualityCheck;
use App\Modules\Manufacturing\Actions\UpdateQualityCheck;
use App\Modules\Manufacturing\Models\ProductionEntry;
use App\Modules\Manufacturing\Models\QualityCheck;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class QualityCheckController extends Controller
{
    public function __construct(private QualityCheckPage $page) {}

    public function index(): Response
    {
        $this->requirePermission('quality_check.view');

        return Inertia::render('documents/Index', $this->page->index());
    }

    public function store(Request $request, ProductionEntry $productionEntry, MakeQualityCheckFromProductionEntry $make): RedirectResponse
    {
        $this->requirePermission('quality_check.create');
        $qc = $make->handle($productionEntry, $request->user());

        return $this->done($qc, "Draf {$qc->number} dibuat dari {$productionEntry->number}.");
    }

    public function show(Request $request, QualityCheck $qualityCheck): Response
    {
        Gate::authorize('view', $qualityCheck);

        return Inertia::render('documents/Show', $this->page->show($qualityCheck, $request->user()));
    }

    public function edit(QualityCheck $qualityCheck): Response
    {
        Gate::authorize('update', $qualityCheck);

        return Inertia::render('manufacturing/QualityCheckForm', $this->page->form($qualityCheck));
    }

    public function update(QualityCheckRequest $request, QualityCheck $qualityCheck, UpdateQualityCheck $update): RedirectResponse
    {
        $update->handle($qualityCheck, $request->validated());

        return $this->done($qualityCheck, "Draf {$qualityCheck->number} diperbarui.");
    }

    public function submit(Request $request, QualityCheck $qualityCheck, SubmitQualityCheck $submit): RedirectResponse
    {
        Gate::authorize('submit', $qualityCheck);
        $submit->handle($qualityCheck, $request->user());

        $msg = $qualityCheck->result === QualityCheck::PASSED
            ? "{$qualityCheck->number} difinalkan. Bets dilepas dari karantina menjadi tersedia."
            : "{$qualityCheck->number} difinalkan. Bets ditandai ditolak.";

        return $this->done($qualityCheck, $msg);
    }

    public function cancel(Request $request, QualityCheck $qualityCheck, CancelQualityCheck $cancel): RedirectResponse
    {
        Gate::authorize('cancel', $qualityCheck);
        $cancel->handle($qualityCheck, $request->user());

        return $this->done($qualityCheck, "{$qualityCheck->number} dibatalkan. Bets kembali berstatus karantina.");
    }

    public function amend(Request $request, QualityCheck $qualityCheck, AmendQualityCheck $amend): RedirectResponse
    {
        Gate::authorize('amend', $qualityCheck);
        $draft = $amend->handle($qualityCheck, $request->user());

        Inertia::flash('toast', ['kind' => 'success', 'message' => "Revisi {$draft->number} dibuat sebagai draf."]);

        return to_route('quality_check.edit', $draft);
    }

    private function done(QualityCheck $qc, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['kind' => 'success', 'message' => $message]);

        return to_route('quality_check.show', $qc);
    }
}
