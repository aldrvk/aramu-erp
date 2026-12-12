<?php

use App\Http\Controllers\Prototype\DocumentController;
use App\Http\Controllers\Prototype\HomeController;
use App\Http\Controllers\Prototype\PageController;
use App\Modules\Accounting\Http\LedgerReportController;
use App\Modules\Inventory\Http\StockAdjustmentController;
use App\Modules\Inventory\Http\StockReportController;
use App\Modules\Manufacturing\Http\BomController;
use App\Modules\Manufacturing\Http\ProductionEntryController;
use App\Modules\Manufacturing\Http\QualityCheckController;
use App\Modules\Manufacturing\Http\WorkOrderController;
use App\Modules\Purchasing\Http\GoodsReceiptController;
use App\Modules\Purchasing\Http\PurchaseInvoiceController;
use App\Modules\Purchasing\Http\PurchaseOrderController;
use App\Modules\Purchasing\Http\SupplierPaymentController;
use App\Modules\Sales\Http\CustomerPaymentController;
use App\Modules\Sales\Http\DeliveryNoteController;
use App\Modules\Sales\Http\SalesInvoiceController;
use App\Modules\Sales\Http\SalesOrderController;
use App\Prototype\Screens;
use Illuminate\Support\Facades\Route;

// Masuk, keluar, ubah profil, dan ganti sandi didaftarkan Fortify (config/fortify.php).

Route::middleware('auth')->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::inertia('/profil', 'account/Profile')->name('profile');

    // Nama route = jenis dokumen, dipakai Kernel\Document\DocumentPage untuk membuat tautan.
    Route::prefix('purchasing/purchase-orders')->name('purchase_order.')->controller(PurchaseOrderController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{purchaseOrder}', 'show')->name('show');
        Route::get('/{purchaseOrder}/edit', 'edit')->name('edit');
        Route::put('/{purchaseOrder}', 'update')->name('update');
        Route::post('/{purchaseOrder}/submit', 'submit')->name('submit');
        Route::post('/{purchaseOrder}/cancel', 'cancel')->name('cancel');
        Route::post('/{purchaseOrder}/amend', 'amend')->name('amend');
    });

    Route::post('purchasing/purchase-orders/{purchaseOrder}/goods-receipts', [GoodsReceiptController::class, 'store'])->name('goods_receipt.store');
    Route::prefix('purchasing/goods-receipts')->name('goods_receipt.')->controller(GoodsReceiptController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{goodsReceipt}', 'show')->name('show');
        Route::get('/{goodsReceipt}/edit', 'edit')->name('edit');
        Route::put('/{goodsReceipt}', 'update')->name('update');
        Route::post('/{goodsReceipt}/submit', 'submit')->name('submit');
        Route::post('/{goodsReceipt}/cancel', 'cancel')->name('cancel');
        Route::post('/{goodsReceipt}/amend', 'amend')->name('amend');
    });

    Route::post('purchasing/goods-receipts/{goodsReceipt}/purchase-invoices', [PurchaseInvoiceController::class, 'store'])->name('purchase_invoice.store');
    Route::prefix('purchasing/purchase-invoices')->name('purchase_invoice.')->controller(PurchaseInvoiceController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{purchaseInvoice}', 'show')->name('show');
        Route::get('/{purchaseInvoice}/edit', 'edit')->name('edit');
        Route::put('/{purchaseInvoice}', 'update')->name('update');
        Route::post('/{purchaseInvoice}/submit', 'submit')->name('submit');
        Route::post('/{purchaseInvoice}/cancel', 'cancel')->name('cancel');
        Route::post('/{purchaseInvoice}/amend', 'amend')->name('amend');
    });

    Route::post('purchasing/purchase-invoices/{purchaseInvoice}/supplier-payments', [SupplierPaymentController::class, 'store'])->name('supplier_payment.store');
    Route::prefix('finance/supplier-payments')->name('supplier_payment.')->controller(SupplierPaymentController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{supplierPayment}', 'show')->name('show');
        Route::get('/{supplierPayment}/edit', 'edit')->name('edit');
        Route::put('/{supplierPayment}', 'update')->name('update');
        Route::post('/{supplierPayment}/submit', 'submit')->name('submit');
        Route::post('/{supplierPayment}/cancel', 'cancel')->name('cancel');
        Route::post('/{supplierPayment}/amend', 'amend')->name('amend');
    });

    Route::prefix('sales/sales-orders')->name('sales_order.')->controller(SalesOrderController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{salesOrder}', 'show')->name('show');
        Route::get('/{salesOrder}/edit', 'edit')->name('edit');
        Route::put('/{salesOrder}', 'update')->name('update');
        Route::post('/{salesOrder}/submit', 'submit')->name('submit');
        Route::post('/{salesOrder}/cancel', 'cancel')->name('cancel');
        Route::post('/{salesOrder}/amend', 'amend')->name('amend');
    });

    Route::post('sales/sales-orders/{salesOrder}/delivery-notes', [DeliveryNoteController::class, 'store'])->name('delivery_note.store');
    Route::prefix('sales/delivery-notes')->name('delivery_note.')->controller(DeliveryNoteController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{deliveryNote}', 'show')->name('show');
        Route::get('/{deliveryNote}/edit', 'edit')->name('edit');
        Route::put('/{deliveryNote}', 'update')->name('update');
        Route::post('/{deliveryNote}/submit', 'submit')->name('submit');
        Route::post('/{deliveryNote}/cancel', 'cancel')->name('cancel');
        Route::post('/{deliveryNote}/amend', 'amend')->name('amend');
    });

    Route::post('sales/delivery-notes/{deliveryNote}/sales-invoices', [SalesInvoiceController::class, 'store'])->name('sales_invoice.store');
    Route::prefix('sales/sales-invoices')->name('sales_invoice.')->controller(SalesInvoiceController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{salesInvoice}', 'show')->name('show');
        Route::get('/{salesInvoice}/edit', 'edit')->name('edit');
        Route::put('/{salesInvoice}', 'update')->name('update');
        Route::post('/{salesInvoice}/submit', 'submit')->name('submit');
        Route::post('/{salesInvoice}/cancel', 'cancel')->name('cancel');
        Route::post('/{salesInvoice}/amend', 'amend')->name('amend');
    });

    Route::post('sales/sales-invoices/{salesInvoice}/customer-payments', [CustomerPaymentController::class, 'store'])->name('customer_payment.store');
    Route::prefix('finance/customer-payments')->name('customer_payment.')->controller(CustomerPaymentController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{customerPayment}', 'show')->name('show');
        Route::get('/{customerPayment}/edit', 'edit')->name('edit');
        Route::put('/{customerPayment}', 'update')->name('update');
        Route::post('/{customerPayment}/submit', 'submit')->name('submit');
        Route::post('/{customerPayment}/cancel', 'cancel')->name('cancel');
        Route::post('/{customerPayment}/amend', 'amend')->name('amend');
    });

    Route::prefix('manufacturing/boms')->name('bom.')->controller(BomController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{bom}', 'show')->name('show');
        Route::get('/{bom}/edit', 'edit')->name('edit');
        Route::put('/{bom}', 'update')->name('update');
        Route::post('/{bom}/submit', 'submit')->name('submit');
        Route::post('/{bom}/cancel', 'cancel')->name('cancel');
    });

    Route::post('manufacturing/boms/{bom}/work-orders', [WorkOrderController::class, 'storeFromBom'])->name('work_order.store_from_bom');
    Route::prefix('manufacturing/work-orders')->name('work_order.')->controller(WorkOrderController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{workOrder}', 'show')->name('show');
        Route::get('/{workOrder}/edit', 'edit')->name('edit');
        Route::put('/{workOrder}', 'update')->name('update');
        Route::post('/{workOrder}/submit', 'submit')->name('submit');
        Route::post('/{workOrder}/cancel', 'cancel')->name('cancel');
        Route::post('/{workOrder}/amend', 'amend')->name('amend');
    });

    Route::post('manufacturing/work-orders/{workOrder}/production-entries', [ProductionEntryController::class, 'store'])->name('production_entry.store');
    Route::prefix('manufacturing/production-entries')->name('production_entry.')->controller(ProductionEntryController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{productionEntry}', 'show')->name('show');
        Route::get('/{productionEntry}/edit', 'edit')->name('edit');
        Route::put('/{productionEntry}', 'update')->name('update');
        Route::post('/{productionEntry}/submit', 'submit')->name('submit');
        Route::post('/{productionEntry}/cancel', 'cancel')->name('cancel');
        Route::post('/{productionEntry}/amend', 'amend')->name('amend');
    });

    Route::post('manufacturing/production-entries/{productionEntry}/quality-checks', [QualityCheckController::class, 'store'])->name('quality_check.store');
    Route::prefix('manufacturing/quality-checks')->name('quality_check.')->controller(QualityCheckController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{qualityCheck}', 'show')->name('show');
        Route::get('/{qualityCheck}/edit', 'edit')->name('edit');
        Route::put('/{qualityCheck}', 'update')->name('update');
        Route::post('/{qualityCheck}/submit', 'submit')->name('submit');
        Route::post('/{qualityCheck}/cancel', 'cancel')->name('cancel');
        Route::post('/{qualityCheck}/amend', 'amend')->name('amend');
    });

    Route::prefix('inventory/stock-adjustments')->name('stock_adjustment.')->controller(StockAdjustmentController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{stockAdjustment}', 'show')->name('show');
        Route::get('/{stockAdjustment}/edit', 'edit')->name('edit');
        Route::put('/{stockAdjustment}', 'update')->name('update');
        Route::post('/{stockAdjustment}/submit', 'submit')->name('submit');
        Route::post('/{stockAdjustment}/cancel', 'cancel')->name('cancel');
        Route::post('/{stockAdjustment}/amend', 'amend')->name('amend');
    });

    if ($prototypeTypes = Screens::prototypeTypes()) {
        Route::whereIn('type', $prototypeTypes)->group(function () {
            Route::get('/documents/{type}', [DocumentController::class, 'index'])->name('documents.index');
            Route::post('/documents/{type}', [DocumentController::class, 'store'])->name('documents.store');
            Route::get('/documents/{type}/{no}', [DocumentController::class, 'show'])->name('documents.show');
            Route::post('/documents/{type}/{no}/{action}', [DocumentController::class, 'action'])->name('documents.action');
        });
    }

    Route::get('/stock', StockReportController::class)->name('stock');
    Route::get('/ledger', LedgerReportController::class)->name('ledger');
    Route::get('/items', [PageController::class, 'items'])->name('items');
    Route::get('/access', [PageController::class, 'access'])->name('access');
});
