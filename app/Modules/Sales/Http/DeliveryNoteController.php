<?php

namespace App\Modules\Sales\Http;

use App\Http\Controllers\Controller;
use App\Modules\Sales\Actions\AmendDeliveryNote;
use App\Modules\Sales\Actions\CancelDeliveryNote;
use App\Modules\Sales\Actions\MakeDeliveryNoteFromSalesOrder;
use App\Modules\Sales\Actions\SubmitDeliveryNote;
use App\Modules\Sales\Actions\UpdateDeliveryNote;
use App\Modules\Sales\Models\DeliveryNote;
use App\Modules\Sales\Models\SalesOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DeliveryNoteController extends Controller
{
    public function __construct(private DeliveryNotePage $page) {}

    public function index(): Response
    {
        $this->requirePermission('delivery_note.view');

        return Inertia::render('documents/Index', $this->page->index());
    }

    public function store(Request $request, SalesOrder $salesOrder, MakeDeliveryNoteFromSalesOrder $make): RedirectResponse
    {
        $this->requirePermission('delivery_note.create');
        $note = $make->handle($salesOrder, $request->user());

        return $this->done($note, "Draf {$note->number} dibuat dari {$salesOrder->number}. Periksa qty, lalu finalkan.");
    }

    public function show(Request $request, DeliveryNote $deliveryNote): Response
    {
        Gate::authorize('view', $deliveryNote);

        return Inertia::render('documents/Show', $this->page->show($deliveryNote, $request->user()));
    }

    public function edit(DeliveryNote $deliveryNote): Response
    {
        Gate::authorize('update', $deliveryNote);

        return Inertia::render('sales/DeliveryNoteForm', $this->page->form($deliveryNote));
    }

    public function update(DeliveryNoteRequest $request, DeliveryNote $deliveryNote, UpdateDeliveryNote $update): RedirectResponse
    {
        $update->handle($deliveryNote, $request->validated());

        return $this->done($deliveryNote, "Draf {$deliveryNote->number} diperbarui.");
    }

    public function submit(Request $request, DeliveryNote $deliveryNote, SubmitDeliveryNote $submit): RedirectResponse
    {
        Gate::authorize('submit', $deliveryNote);
        $submit->handle($deliveryNote, $request->user());

        return $this->done($deliveryNote, "{$deliveryNote->number} difinalkan. Stok keluar dengan FEFO dan jurnal HPP sudah ditulis.");
    }

    public function cancel(Request $request, DeliveryNote $deliveryNote, CancelDeliveryNote $cancel): RedirectResponse
    {
        Gate::authorize('cancel', $deliveryNote);
        $cancel->handle($deliveryNote, $request->user());

        return $this->done($deliveryNote, "{$deliveryNote->number} dibatalkan. Stok dan jurnal mendapat baris pembalik.");
    }

    public function amend(Request $request, DeliveryNote $deliveryNote, AmendDeliveryNote $amend): RedirectResponse
    {
        Gate::authorize('amend', $deliveryNote);
        $draft = $amend->handle($deliveryNote, $request->user());

        Inertia::flash('toast', ['kind' => 'success', 'message' => "Revisi {$draft->number} dibuat sebagai draf."]);

        return to_route('delivery_note.edit', $draft);
    }

    private function done(DeliveryNote $note, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['kind' => 'success', 'message' => $message]);

        return to_route('delivery_note.show', $note);
    }
}
