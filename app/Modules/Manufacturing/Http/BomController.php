<?php

namespace App\Modules\Manufacturing\Http;

use App\Http\Controllers\Controller;
use App\Modules\Manufacturing\Actions\CancelBom;
use App\Modules\Manufacturing\Actions\CreateBom;
use App\Modules\Manufacturing\Actions\SubmitBom;
use App\Modules\Manufacturing\Actions\UpdateBom;
use App\Modules\Manufacturing\Models\Bom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BomController extends Controller
{
    public function __construct(private BomPage $page) {}

    public function index(): Response
    {
        $this->requirePermission('bom.view');

        return Inertia::render('documents/Index', $this->page->index());
    }

    public function create(): Response
    {
        $this->requirePermission('bom.create');

        return Inertia::render('manufacturing/BomForm', $this->page->form());
    }

    public function store(BomRequest $request, CreateBom $create): RedirectResponse
    {
        $bom = $create->handle($request->validated(), $request->user());

        return $this->done($bom, "Draf {$bom->number} dibuat. Menunggu persetujuan Manajer.");
    }

    public function show(Request $request, Bom $bom): Response
    {
        Gate::authorize('view', $bom);

        return Inertia::render('documents/Show', $this->page->show($bom, $request->user()));
    }

    public function edit(Bom $bom): Response
    {
        Gate::authorize('update', $bom);

        return Inertia::render('manufacturing/BomForm', $this->page->form($bom));
    }

    public function update(BomRequest $request, Bom $bom, UpdateBom $update): RedirectResponse
    {
        $update->handle($bom, $request->validated());

        return $this->done($bom, "Draf {$bom->number} diperbarui.");
    }

    public function submit(Request $request, Bom $bom, SubmitBom $submit): RedirectResponse
    {
        Gate::authorize('submit', $bom);
        $submit->handle($bom, $request->user());

        return $this->done($bom, "{$bom->number} difinalkan dan siap dipakai Perintah Produksi.");
    }

    public function cancel(Request $request, Bom $bom, CancelBom $cancel): RedirectResponse
    {
        Gate::authorize('cancel', $bom);
        $cancel->handle($bom, $request->user());

        return $this->done($bom, "{$bom->number} dibatalkan.");
    }

    private function done(Bom $bom, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['kind' => 'success', 'message' => $message]);

        return to_route('bom.show', $bom);
    }
}
