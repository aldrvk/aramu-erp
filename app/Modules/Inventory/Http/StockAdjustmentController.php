<?php

namespace App\Modules\Inventory\Http;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Actions\AmendStockAdjustment;
use App\Modules\Inventory\Actions\CancelStockAdjustment;
use App\Modules\Inventory\Actions\CreateStockAdjustment;
use App\Modules\Inventory\Actions\SubmitStockAdjustment;
use App\Modules\Inventory\Actions\UpdateStockAdjustment;
use App\Modules\Inventory\Models\StockAdjustment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class StockAdjustmentController extends Controller
{
    public function __construct(private StockAdjustmentPage $page) {}

    public function index(): Response
    {
        $this->requirePermission('stock_adjustment.view');

        return Inertia::render('documents/Index', $this->page->index());
    }

    public function create(): Response
    {
        $this->requirePermission('stock_adjustment.create');

        return Inertia::render('inventory/StockAdjustmentForm', $this->page->form());
    }

    public function store(StockAdjustmentRequest $request, CreateStockAdjustment $create): RedirectResponse
    {
        $adjustment = $create->handle($request->validated(), $request->user());

        return $this->done($adjustment, "Draf {$adjustment->number} dibuat. Menunggu persetujuan Manajer.");
    }

    public function show(Request $request, StockAdjustment $stockAdjustment): Response
    {
        Gate::authorize('view', $stockAdjustment);

        return Inertia::render('documents/Show', $this->page->show($stockAdjustment, $request->user()));
    }

    public function edit(StockAdjustment $stockAdjustment): Response
    {
        Gate::authorize('update', $stockAdjustment);

        return Inertia::render('inventory/StockAdjustmentForm', $this->page->form($stockAdjustment));
    }

    public function update(StockAdjustmentRequest $request, StockAdjustment $stockAdjustment, UpdateStockAdjustment $update): RedirectResponse
    {
        $update->handle($stockAdjustment, $request->validated());

        return $this->done($stockAdjustment, "Draf {$stockAdjustment->number} diperbarui.");
    }

    public function submit(Request $request, StockAdjustment $stockAdjustment, SubmitStockAdjustment $submit): RedirectResponse
    {
        Gate::authorize('submit', $stockAdjustment);
        $submit->handle($stockAdjustment, $request->user());

        return $this->done($stockAdjustment, "{$stockAdjustment->number} difinalkan. Mutasi stok dan jurnal selisih persediaan sudah ditulis.");
    }

    public function cancel(Request $request, StockAdjustment $stockAdjustment, CancelStockAdjustment $cancel): RedirectResponse
    {
        Gate::authorize('cancel', $stockAdjustment);
        $cancel->handle($stockAdjustment, $request->user());

        return $this->done($stockAdjustment, "{$stockAdjustment->number} dibatalkan. Stok dan jurnal mendapat baris pembalik.");
    }

    public function amend(Request $request, StockAdjustment $stockAdjustment, AmendStockAdjustment $amend): RedirectResponse
    {
        Gate::authorize('amend', $stockAdjustment);
        $draft = $amend->handle($stockAdjustment, $request->user());

        Inertia::flash('toast', ['kind' => 'success', 'message' => "Revisi {$draft->number} dibuat sebagai draf."]);

        return to_route('stock_adjustment.edit', $draft);
    }

    private function done(StockAdjustment $adjustment, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['kind' => 'success', 'message' => $message]);

        return to_route('stock_adjustment.show', $adjustment);
    }
}
