<?php

namespace App\Modules\Purchasing\Http;

use App\Http\Controllers\Controller;
use App\Modules\Purchasing\Actions\AmendSupplierPayment;
use App\Modules\Purchasing\Actions\CancelSupplierPayment;
use App\Modules\Purchasing\Actions\MakeSupplierPaymentFromPurchaseInvoice;
use App\Modules\Purchasing\Actions\SubmitSupplierPayment;
use App\Modules\Purchasing\Actions\UpdateSupplierPayment;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Purchasing\Models\SupplierPayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SupplierPaymentController extends Controller
{
    public function __construct(private SupplierPaymentPage $page) {}

    public function index(): Response
    {
        $this->requirePermission('supplier_payment.view');

        return Inertia::render('documents/Index', $this->page->index());
    }

    public function store(Request $request, PurchaseInvoice $purchaseInvoice, MakeSupplierPaymentFromPurchaseInvoice $make): RedirectResponse
    {
        $this->requirePermission('supplier_payment.create');
        $payment = $make->handle($purchaseInvoice, $request->user());

        return $this->done($payment, "Draf {$payment->number} dibuat dari {$purchaseInvoice->number}.");
    }

    public function show(Request $request, SupplierPayment $supplierPayment): Response
    {
        Gate::authorize('view', $supplierPayment);

        return Inertia::render('documents/Show', $this->page->show($supplierPayment, $request->user()));
    }

    public function edit(SupplierPayment $supplierPayment): Response
    {
        Gate::authorize('update', $supplierPayment);

        return Inertia::render('purchasing/SupplierPaymentForm', $this->page->form($supplierPayment));
    }

    public function update(SupplierPaymentRequest $request, SupplierPayment $supplierPayment, UpdateSupplierPayment $update): RedirectResponse
    {
        $update->handle($supplierPayment, $request->validated());

        return $this->done($supplierPayment, "Draf {$supplierPayment->number} diperbarui.");
    }

    public function submit(Request $request, SupplierPayment $supplierPayment, SubmitSupplierPayment $submit): RedirectResponse
    {
        Gate::authorize('submit', $supplierPayment);
        $submit->handle($supplierPayment, $request->user());

        return $this->done($supplierPayment, "{$supplierPayment->number} difinalkan. Jurnal pelunasan hutang sudah ditulis.");
    }

    public function cancel(Request $request, SupplierPayment $supplierPayment, CancelSupplierPayment $cancel): RedirectResponse
    {
        Gate::authorize('cancel', $supplierPayment);
        $cancel->handle($supplierPayment, $request->user());

        return $this->done($supplierPayment, "{$supplierPayment->number} dibatalkan. Jurnal mendapat baris pembalik.");
    }

    public function amend(Request $request, SupplierPayment $supplierPayment, AmendSupplierPayment $amend): RedirectResponse
    {
        Gate::authorize('amend', $supplierPayment);
        $draft = $amend->handle($supplierPayment, $request->user());

        Inertia::flash('toast', ['kind' => 'success', 'message' => "Revisi {$draft->number} dibuat sebagai draf."]);

        return to_route('supplier_payment.edit', $draft);
    }

    private function done(SupplierPayment $payment, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['kind' => 'success', 'message' => $message]);

        return to_route('supplier_payment.show', $payment);
    }
}
