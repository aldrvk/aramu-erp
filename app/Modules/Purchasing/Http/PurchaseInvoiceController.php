<?php

namespace App\Modules\Purchasing\Http;

use App\Http\Controllers\Controller;
use App\Modules\Purchasing\Actions\AmendPurchaseInvoice;
use App\Modules\Purchasing\Actions\CancelPurchaseInvoice;
use App\Modules\Purchasing\Actions\MakePurchaseInvoiceFromGoodsReceipt;
use App\Modules\Purchasing\Actions\SubmitPurchaseInvoice;
use App\Modules\Purchasing\Actions\UpdatePurchaseInvoice;
use App\Modules\Purchasing\Models\GoodsReceipt;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PurchaseInvoiceController extends Controller
{
    public function __construct(private PurchaseInvoicePage $page) {}

    public function index(): Response
    {
        $this->requirePermission('purchase_invoice.view');

        return Inertia::render('documents/Index', $this->page->index());
    }

    public function store(Request $request, GoodsReceipt $goodsReceipt, MakePurchaseInvoiceFromGoodsReceipt $make): RedirectResponse
    {
        $this->requirePermission('purchase_invoice.create');
        $invoice = $make->handle($goodsReceipt, $request->user());

        return $this->done($invoice, "Draf {$invoice->number} dibuat dari {$goodsReceipt->number}.");
    }

    public function show(Request $request, PurchaseInvoice $purchaseInvoice): Response
    {
        Gate::authorize('view', $purchaseInvoice);

        return Inertia::render('documents/Show', $this->page->show($purchaseInvoice, $request->user()));
    }

    public function edit(PurchaseInvoice $purchaseInvoice): Response
    {
        Gate::authorize('update', $purchaseInvoice);

        return Inertia::render('purchasing/PurchaseInvoiceForm', $this->page->form($purchaseInvoice));
    }

    public function update(PurchaseInvoiceRequest $request, PurchaseInvoice $purchaseInvoice, UpdatePurchaseInvoice $update): RedirectResponse
    {
        $update->handle($purchaseInvoice, $request->validated());

        return $this->done($purchaseInvoice, "Draf {$purchaseInvoice->number} diperbarui.");
    }

    public function submit(Request $request, PurchaseInvoice $purchaseInvoice, SubmitPurchaseInvoice $submit): RedirectResponse
    {
        Gate::authorize('submit', $purchaseInvoice);
        $submit->handle($purchaseInvoice, $request->user());

        return $this->done($purchaseInvoice, "{$purchaseInvoice->number} difinalkan. Jurnal hutang dan PPN Masukan sudah ditulis.");
    }

    public function cancel(Request $request, PurchaseInvoice $purchaseInvoice, CancelPurchaseInvoice $cancel): RedirectResponse
    {
        Gate::authorize('cancel', $purchaseInvoice);
        $cancel->handle($purchaseInvoice, $request->user());

        return $this->done($purchaseInvoice, "{$purchaseInvoice->number} dibatalkan. Jurnal mendapat baris pembalik.");
    }

    public function amend(Request $request, PurchaseInvoice $purchaseInvoice, AmendPurchaseInvoice $amend): RedirectResponse
    {
        Gate::authorize('amend', $purchaseInvoice);
        $draft = $amend->handle($purchaseInvoice, $request->user());

        Inertia::flash('toast', ['kind' => 'success', 'message' => "Revisi {$draft->number} dibuat sebagai draf."]);

        return to_route('purchase_invoice.edit', $draft);
    }

    private function done(PurchaseInvoice $invoice, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['kind' => 'success', 'message' => $message]);

        return to_route('purchase_invoice.show', $invoice);
    }
}
