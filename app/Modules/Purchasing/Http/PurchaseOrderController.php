<?php

namespace App\Modules\Purchasing\Http;

use App\Http\Controllers\Controller;
use App\Modules\Purchasing\Actions\AmendPurchaseOrder;
use App\Modules\Purchasing\Actions\CancelPurchaseOrder;
use App\Modules\Purchasing\Actions\CreatePurchaseOrder;
use App\Modules\Purchasing\Actions\SubmitPurchaseOrder;
use App\Modules\Purchasing\Actions\UpdatePurchaseOrder;
use App\Modules\Purchasing\Models\PurchaseOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PurchaseOrderController extends Controller
{
    public function __construct(private PurchaseOrderPage $page) {}

    public function index(): Response
    {
        $this->requirePermission('purchase_order.view');

        return Inertia::render('documents/Index', $this->page->index());
    }

    public function create(): Response
    {
        $this->requirePermission('purchase_order.create');

        return Inertia::render('purchasing/PurchaseOrderForm', $this->page->form());
    }

    public function store(PurchaseOrderRequest $request, CreatePurchaseOrder $create): RedirectResponse
    {
        $order = $create->handle($request->validated(), $request->user());

        return $this->done($order, "Draf {$order->number} disimpan.");
    }

    public function show(Request $request, PurchaseOrder $purchaseOrder): Response
    {
        Gate::authorize('view', $purchaseOrder);

        return Inertia::render('documents/Show', $this->page->show($purchaseOrder, $request->user()));
    }

    public function edit(PurchaseOrder $purchaseOrder): Response
    {
        Gate::authorize('update', $purchaseOrder);

        return Inertia::render('purchasing/PurchaseOrderForm', $this->page->form($purchaseOrder));
    }

    public function update(PurchaseOrderRequest $request, PurchaseOrder $purchaseOrder, UpdatePurchaseOrder $update): RedirectResponse
    {
        $update->handle($purchaseOrder, $request->validated());

        return $this->done($purchaseOrder, "Draf {$purchaseOrder->number} diperbarui.");
    }

    public function submit(Request $request, PurchaseOrder $purchaseOrder, SubmitPurchaseOrder $submit): RedirectResponse
    {
        Gate::authorize('submit', $purchaseOrder);
        $submit->handle($purchaseOrder, $request->user());

        return $this->done($purchaseOrder, "{$purchaseOrder->number} difinalkan dan terkunci.");
    }

    public function cancel(Request $request, PurchaseOrder $purchaseOrder, CancelPurchaseOrder $cancel): RedirectResponse
    {
        Gate::authorize('cancel', $purchaseOrder);
        $cancel->handle($purchaseOrder, $request->user());

        return $this->done($purchaseOrder, "{$purchaseOrder->number} dibatalkan.");
    }

    public function amend(Request $request, PurchaseOrder $purchaseOrder, AmendPurchaseOrder $amend): RedirectResponse
    {
        Gate::authorize('amend', $purchaseOrder);
        $draft = $amend->handle($purchaseOrder, $request->user());

        Inertia::flash('toast', ['kind' => 'success', 'message' => "Revisi {$draft->number} dibuat sebagai draf."]);

        return to_route('purchase_order.edit', $draft);
    }

    private function done(PurchaseOrder $order, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['kind' => 'success', 'message' => $message]);

        return to_route('purchase_order.show', $order);
    }
}
