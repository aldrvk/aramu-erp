<?php

namespace App\Modules\Purchasing\Http;

use App\Http\Controllers\Controller;
use App\Modules\Purchasing\Actions\AmendGoodsReceipt;
use App\Modules\Purchasing\Actions\CancelGoodsReceipt;
use App\Modules\Purchasing\Actions\MakeGoodsReceiptFromPurchaseOrder;
use App\Modules\Purchasing\Actions\SubmitGoodsReceipt;
use App\Modules\Purchasing\Actions\UpdateGoodsReceipt;
use App\Modules\Purchasing\Models\GoodsReceipt;
use App\Modules\Purchasing\Models\PurchaseOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class GoodsReceiptController extends Controller
{
    public function __construct(private GoodsReceiptPage $page) {}

    public function index(): Response
    {
        $this->requirePermission('goods_receipt.view');

        return Inertia::render('documents/Index', $this->page->index());
    }

    public function store(Request $request, PurchaseOrder $purchaseOrder, MakeGoodsReceiptFromPurchaseOrder $make): RedirectResponse
    {
        $this->requirePermission('goods_receipt.create');
        $receipt = $make->handle($purchaseOrder, $request->user());

        return $this->done($receipt, "Draf {$receipt->number} dibuat dari {$purchaseOrder->number}. Lengkapi kode bets dan kedaluwarsa, lalu finalkan.");
    }

    public function show(Request $request, GoodsReceipt $goodsReceipt): Response
    {
        Gate::authorize('view', $goodsReceipt);

        return Inertia::render('documents/Show', $this->page->show($goodsReceipt, $request->user()));
    }

    public function edit(GoodsReceipt $goodsReceipt): Response
    {
        Gate::authorize('update', $goodsReceipt);

        return Inertia::render('purchasing/GoodsReceiptForm', $this->page->form($goodsReceipt));
    }

    public function update(GoodsReceiptRequest $request, GoodsReceipt $goodsReceipt, UpdateGoodsReceipt $update): RedirectResponse
    {
        $update->handle($goodsReceipt, $request->validated());

        return $this->done($goodsReceipt, "Draf {$goodsReceipt->number} diperbarui.");
    }

    public function submit(Request $request, GoodsReceipt $goodsReceipt, SubmitGoodsReceipt $submit): RedirectResponse
    {
        Gate::authorize('submit', $goodsReceipt);
        $submit->handle($goodsReceipt, $request->user());

        return $this->done($goodsReceipt, "{$goodsReceipt->number} difinalkan. Stok masuk dan jurnal persediaan sudah ditulis.");
    }

    public function cancel(Request $request, GoodsReceipt $goodsReceipt, CancelGoodsReceipt $cancel): RedirectResponse
    {
        Gate::authorize('cancel', $goodsReceipt);
        $cancel->handle($goodsReceipt, $request->user());

        return $this->done($goodsReceipt, "{$goodsReceipt->number} dibatalkan. Stok dan jurnal mendapat baris pembalik.");
    }

    public function amend(Request $request, GoodsReceipt $goodsReceipt, AmendGoodsReceipt $amend): RedirectResponse
    {
        Gate::authorize('amend', $goodsReceipt);
        $draft = $amend->handle($goodsReceipt, $request->user());

        Inertia::flash('toast', ['kind' => 'success', 'message' => "Revisi {$draft->number} dibuat sebagai draf."]);

        return to_route('goods_receipt.edit', $draft);
    }

    private function done(GoodsReceipt $receipt, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['kind' => 'success', 'message' => $message]);

        return to_route('goods_receipt.show', $receipt);
    }
}
