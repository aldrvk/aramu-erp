<?php

namespace App\Modules\Sales\Http;

use App\Http\Controllers\Controller;
use App\Modules\Sales\Actions\AmendSalesInvoice;
use App\Modules\Sales\Actions\CancelSalesInvoice;
use App\Modules\Sales\Actions\MakeSalesInvoiceFromDeliveryNote;
use App\Modules\Sales\Actions\SubmitSalesInvoice;
use App\Modules\Sales\Actions\UpdateSalesInvoice;
use App\Modules\Sales\Models\DeliveryNote;
use App\Modules\Sales\Models\SalesInvoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SalesInvoiceController extends Controller
{
    public function __construct(private SalesInvoicePage $page) {}

    public function index(): Response
    {
        $this->requirePermission('sales_invoice.view');

        return Inertia::render('documents/Index', $this->page->index());
    }

    public function store(Request $request, DeliveryNote $deliveryNote, MakeSalesInvoiceFromDeliveryNote $make): RedirectResponse
    {
        $this->requirePermission('sales_invoice.create');
        $invoice = $make->handle($deliveryNote, $request->user());

        return $this->done($invoice, "Draf {$invoice->number} dibuat dari {$deliveryNote->number}. Periksa tanggal faktur, lalu finalkan.");
    }

    public function show(Request $request, SalesInvoice $salesInvoice): Response
    {
        Gate::authorize('view', $salesInvoice);

        return Inertia::render('documents/Show', $this->page->show($salesInvoice, $request->user()));
    }

    public function edit(SalesInvoice $salesInvoice): Response
    {
        Gate::authorize('update', $salesInvoice);

        return Inertia::render('sales/SalesInvoiceForm', $this->page->form($salesInvoice));
    }

    public function update(SalesInvoiceRequest $request, SalesInvoice $salesInvoice, UpdateSalesInvoice $update): RedirectResponse
    {
        $update->handle($salesInvoice, $request->validated());

        return $this->done($salesInvoice, "Draf {$salesInvoice->number} diperbarui.");
    }

    public function submit(Request $request, SalesInvoice $salesInvoice, SubmitSalesInvoice $submit): RedirectResponse
    {
        Gate::authorize('submit', $salesInvoice);
        $submit->handle($salesInvoice, $request->user());

        return $this->done($salesInvoice, "{$salesInvoice->number} difinalkan. Jurnal piutang, penjualan, dan PPN Keluaran sudah ditulis.");
    }

    public function cancel(Request $request, SalesInvoice $salesInvoice, CancelSalesInvoice $cancel): RedirectResponse
    {
        Gate::authorize('cancel', $salesInvoice);
        $cancel->handle($salesInvoice, $request->user());

        return $this->done($salesInvoice, "{$salesInvoice->number} dibatalkan. Jurnal mendapat baris pembalik.");
    }

    public function amend(Request $request, SalesInvoice $salesInvoice, AmendSalesInvoice $amend): RedirectResponse
    {
        Gate::authorize('amend', $salesInvoice);
        $draft = $amend->handle($salesInvoice, $request->user());

        Inertia::flash('toast', ['kind' => 'success', 'message' => "Revisi {$draft->number} dibuat sebagai draf."]);

        return to_route('sales_invoice.show', $draft);
    }

    private function done(SalesInvoice $invoice, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['kind' => 'success', 'message' => $message]);

        return to_route('sales_invoice.show', $invoice);
    }
}
