<?php

namespace App\Modules\Sales\Http;

use App\Http\Controllers\Controller;
use App\Modules\Sales\Actions\AmendCustomerPayment;
use App\Modules\Sales\Actions\CancelCustomerPayment;
use App\Modules\Sales\Actions\MakeCustomerPaymentFromSalesInvoice;
use App\Modules\Sales\Actions\SubmitCustomerPayment;
use App\Modules\Sales\Actions\UpdateCustomerPayment;
use App\Modules\Sales\Models\CustomerPayment;
use App\Modules\Sales\Models\SalesInvoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CustomerPaymentController extends Controller
{
    public function __construct(private CustomerPaymentPage $page) {}

    public function index(): Response
    {
        $this->requirePermission('customer_payment.view');

        return Inertia::render('documents/Index', $this->page->index());
    }

    public function store(Request $request, SalesInvoice $salesInvoice, MakeCustomerPaymentFromSalesInvoice $make): RedirectResponse
    {
        $this->requirePermission('customer_payment.create');
        $payment = $make->handle($salesInvoice, $request->user());

        return $this->done($payment, "Draf {$payment->number} dibuat dari {$salesInvoice->number} sebesar sisa tagihan. Sesuaikan nilai dan akunnya, lalu finalkan.");
    }

    public function show(Request $request, CustomerPayment $customerPayment): Response
    {
        Gate::authorize('view', $customerPayment);

        return Inertia::render('documents/Show', $this->page->show($customerPayment, $request->user()));
    }

    public function edit(CustomerPayment $customerPayment): Response
    {
        Gate::authorize('update', $customerPayment);

        return Inertia::render('sales/CustomerPaymentForm', $this->page->form($customerPayment));
    }

    public function update(CustomerPaymentRequest $request, CustomerPayment $customerPayment, UpdateCustomerPayment $update): RedirectResponse
    {
        $update->handle($customerPayment, $request->validated());

        return $this->done($customerPayment, "Draf {$customerPayment->number} diperbarui.");
    }

    public function submit(Request $request, CustomerPayment $customerPayment, SubmitCustomerPayment $submit): RedirectResponse
    {
        Gate::authorize('submit', $customerPayment);
        $submit->handle($customerPayment, $request->user());

        return $this->done($customerPayment, "{$customerPayment->number} difinalkan. Jurnal kas atau bank dan pelunasan piutang sudah ditulis.");
    }

    public function cancel(Request $request, CustomerPayment $customerPayment, CancelCustomerPayment $cancel): RedirectResponse
    {
        Gate::authorize('cancel', $customerPayment);
        $cancel->handle($customerPayment, $request->user());

        return $this->done($customerPayment, "{$customerPayment->number} dibatalkan. Jurnal mendapat baris pembalik.");
    }

    public function amend(Request $request, CustomerPayment $customerPayment, AmendCustomerPayment $amend): RedirectResponse
    {
        Gate::authorize('amend', $customerPayment);
        $draft = $amend->handle($customerPayment, $request->user());

        Inertia::flash('toast', ['kind' => 'success', 'message' => "Revisi {$draft->number} dibuat sebagai draf."]);

        return to_route('customer_payment.edit', $draft);
    }

    private function done(CustomerPayment $payment, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['kind' => 'success', 'message' => $message]);

        return to_route('customer_payment.show', $payment);
    }
}
