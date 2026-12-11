<?php

namespace App\Modules\Sales\Http;

use App\Http\Controllers\Controller;
use App\Modules\Sales\Actions\AmendSalesOrder;
use App\Modules\Sales\Actions\CancelSalesOrder;
use App\Modules\Sales\Actions\CreateSalesOrder;
use App\Modules\Sales\Actions\SubmitSalesOrder;
use App\Modules\Sales\Actions\UpdateSalesOrder;
use App\Modules\Sales\Models\SalesOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SalesOrderController extends Controller
{
    public function __construct(private SalesOrderPage $page) {}

    public function index(): Response
    {
        $this->requirePermission('sales_order.view');

        return Inertia::render('documents/Index', $this->page->index());
    }

    public function create(): Response
    {
        $this->requirePermission('sales_order.create');

        return Inertia::render('sales/SalesOrderForm', $this->page->form());
    }

    public function store(SalesOrderRequest $request, CreateSalesOrder $create): RedirectResponse
    {
        $order = $create->handle($request->validated(), $request->user());

        return $this->done($order, "Draf {$order->number} disimpan.");
    }

    public function show(Request $request, SalesOrder $salesOrder): Response
    {
        Gate::authorize('view', $salesOrder);

        return Inertia::render('documents/Show', $this->page->show($salesOrder, $request->user()));
    }

    public function edit(SalesOrder $salesOrder): Response
    {
        Gate::authorize('update', $salesOrder);

        return Inertia::render('sales/SalesOrderForm', $this->page->form($salesOrder));
    }

    public function update(SalesOrderRequest $request, SalesOrder $salesOrder, UpdateSalesOrder $update): RedirectResponse
    {
        $update->handle($salesOrder, $request->validated());

        return $this->done($salesOrder, "Draf {$salesOrder->number} diperbarui.");
    }

    public function submit(Request $request, SalesOrder $salesOrder, SubmitSalesOrder $submit): RedirectResponse
    {
        Gate::authorize('submit', $salesOrder);
        $submit->handle($salesOrder, $request->user());

        return $this->done($salesOrder, "{$salesOrder->number} difinalkan dan terkunci.");
    }

    public function cancel(Request $request, SalesOrder $salesOrder, CancelSalesOrder $cancel): RedirectResponse
    {
        Gate::authorize('cancel', $salesOrder);
        $cancel->handle($salesOrder, $request->user());

        return $this->done($salesOrder, "{$salesOrder->number} dibatalkan.");
    }

    public function amend(Request $request, SalesOrder $salesOrder, AmendSalesOrder $amend): RedirectResponse
    {
        Gate::authorize('amend', $salesOrder);
        $draft = $amend->handle($salesOrder, $request->user());

        Inertia::flash('toast', ['kind' => 'success', 'message' => "Revisi {$draft->number} dibuat sebagai draf."]);

        return to_route('sales_order.edit', $draft);
    }

    private function done(SalesOrder $order, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['kind' => 'success', 'message' => $message]);

        return to_route('sales_order.show', $order);
    }
}
