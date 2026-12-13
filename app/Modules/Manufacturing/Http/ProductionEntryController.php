<?php

namespace App\Modules\Manufacturing\Http;

use App\Http\Controllers\Controller;
use App\Modules\Manufacturing\Actions\AmendProductionEntry;
use App\Modules\Manufacturing\Actions\CancelProductionEntry;
use App\Modules\Manufacturing\Actions\MakeProductionEntryFromWorkOrder;
use App\Modules\Manufacturing\Actions\SubmitProductionEntry;
use App\Modules\Manufacturing\Actions\UpdateProductionEntry;
use App\Modules\Manufacturing\Models\ProductionEntry;
use App\Modules\Manufacturing\Models\WorkOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProductionEntryController extends Controller
{
    public function __construct(private ProductionEntryPage $page) {}

    public function index(): Response
    {
        $this->requirePermission('production_entry.view');

        return Inertia::render('documents/Index', $this->page->index());
    }

    public function store(Request $request, WorkOrder $workOrder, MakeProductionEntryFromWorkOrder $make): RedirectResponse
    {
        $this->requirePermission('production_entry.create');
        $entry = $make->handle($workOrder, $request->user());

        return $this->done($entry, "Draf {$entry->number} dibuat dari {$workOrder->number}.");
    }

    public function show(Request $request, ProductionEntry $productionEntry): Response
    {
        Gate::authorize('view', $productionEntry);

        return Inertia::render('documents/Show', $this->page->show($productionEntry, $request->user()));
    }

    public function edit(ProductionEntry $productionEntry): Response
    {
        Gate::authorize('update', $productionEntry);

        return Inertia::render('manufacturing/ProductionEntryForm', $this->page->form($productionEntry));
    }

    public function update(ProductionEntryRequest $request, ProductionEntry $productionEntry, UpdateProductionEntry $update): RedirectResponse
    {
        $update->handle($productionEntry, $request->validated());

        return $this->done($productionEntry, "Draf {$productionEntry->number} diperbarui.");
    }

    public function submit(Request $request, ProductionEntry $productionEntry, SubmitProductionEntry $submit): RedirectResponse
    {
        Gate::authorize('submit', $productionEntry);
        $submit->handle($productionEntry, $request->user());

        return $this->done($productionEntry, "{$productionEntry->number} difinalkan. Bahan keluar FEFO dan bets barang jadi masuk karantina.");
    }

    public function cancel(Request $request, ProductionEntry $productionEntry, CancelProductionEntry $cancel): RedirectResponse
    {
        Gate::authorize('cancel', $productionEntry);
        $cancel->handle($productionEntry, $request->user());

        return $this->done($productionEntry, "{$productionEntry->number} dibatalkan. Stok dan jurnal mendapat baris pembalik.");
    }

    public function amend(Request $request, ProductionEntry $productionEntry, AmendProductionEntry $amend): RedirectResponse
    {
        Gate::authorize('amend', $productionEntry);
        $draft = $amend->handle($productionEntry, $request->user());

        Inertia::flash('toast', ['kind' => 'success', 'message' => "Revisi {$draft->number} dibuat sebagai draf."]);

        return to_route('production_entry.edit', $draft);
    }

    private function done(ProductionEntry $entry, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['kind' => 'success', 'message' => $message]);

        return to_route('production_entry.show', $entry);
    }
}
