<?php

namespace App\Modules\Manufacturing\Http;

use App\Http\Controllers\Controller;
use App\Modules\Manufacturing\Actions\AmendWorkOrder;
use App\Modules\Manufacturing\Actions\CancelWorkOrder;
use App\Modules\Manufacturing\Actions\CreateWorkOrder;
use App\Modules\Manufacturing\Actions\MakeWorkOrderFromBom;
use App\Modules\Manufacturing\Actions\SubmitWorkOrder;
use App\Modules\Manufacturing\Actions\UpdateWorkOrder;
use App\Modules\Manufacturing\Models\Bom;
use App\Modules\Manufacturing\Models\WorkOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class WorkOrderController extends Controller
{
    public function __construct(private WorkOrderPage $page) {}

    public function index(): Response
    {
        $this->requirePermission('work_order.view');

        return Inertia::render('documents/Index', $this->page->index());
    }

    public function create(): Response
    {
        $this->requirePermission('work_order.create');

        return Inertia::render('manufacturing/WorkOrderForm', $this->page->form());
    }

    public function store(WorkOrderRequest $request, CreateWorkOrder $create): RedirectResponse
    {
        $order = $create->handle($request->validated(), $request->user());

        return $this->done($order, "Draf {$order->number} dibuat dari BoM final terbaru.");
    }

    public function storeFromBom(Request $request, Bom $bom, MakeWorkOrderFromBom $make): RedirectResponse
    {
        $this->requirePermission('work_order.create');
        $order = $make->handle($bom, $request->user());

        return $this->done($order, "Draf {$order->number} dibuat dari {$bom->number}.");
    }

    public function show(Request $request, WorkOrder $workOrder): Response
    {
        Gate::authorize('view', $workOrder);

        return Inertia::render('documents/Show', $this->page->show($workOrder, $request->user()));
    }

    public function edit(WorkOrder $workOrder): Response
    {
        Gate::authorize('update', $workOrder);

        return Inertia::render('manufacturing/WorkOrderForm', $this->page->form($workOrder));
    }

    public function update(WorkOrderRequest $request, WorkOrder $workOrder, UpdateWorkOrder $update): RedirectResponse
    {
        $update->handle($workOrder, $request->validated());

        return $this->done($workOrder, "Draf {$workOrder->number} diperbarui.");
    }

    public function submit(Request $request, WorkOrder $workOrder, SubmitWorkOrder $submit): RedirectResponse
    {
        Gate::authorize('submit', $workOrder);
        $submit->handle($workOrder, $request->user());

        return $this->done($workOrder, "{$workOrder->number} difinalkan dan siap diproduksi.");
    }

    public function cancel(Request $request, WorkOrder $workOrder, CancelWorkOrder $cancel): RedirectResponse
    {
        Gate::authorize('cancel', $workOrder);
        $cancel->handle($workOrder, $request->user());

        return $this->done($workOrder, "{$workOrder->number} dibatalkan.");
    }

    public function amend(Request $request, WorkOrder $workOrder, AmendWorkOrder $amend): RedirectResponse
    {
        Gate::authorize('amend', $workOrder);
        $draft = $amend->handle($workOrder, $request->user());

        Inertia::flash('toast', ['kind' => 'success', 'message' => "Revisi {$draft->number} dibuat sebagai draf."]);

        return to_route('work_order.edit', $draft);
    }

    private function done(WorkOrder $order, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['kind' => 'success', 'message' => $message]);

        return to_route('work_order.show', $order);
    }
}
