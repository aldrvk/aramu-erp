<?php

namespace App\Providers;

use App\Kernel\Document\Document;
use App\Kernel\Document\DocumentPolicy;
use App\Modules\Purchasing\Models\GoodsReceipt;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Purchasing\Models\PurchaseOrder;
use App\Modules\Purchasing\Models\SupplierPayment;
use App\Modules\Sales\Models\CustomerPayment;
use App\Modules\Sales\Models\DeliveryNote;
use App\Modules\Sales\Models\SalesInvoice;
use App\Modules\Sales\Models\SalesOrder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Document::class, DocumentPolicy::class);

        // Alias = kunci jenis dokumen di config/aramu_permissions.php, disimpan di kolom source_type.
        Relation::morphMap([
            'purchase_order' => PurchaseOrder::class,
            'goods_receipt' => GoodsReceipt::class,
            'purchase_invoice' => PurchaseInvoice::class,
            'supplier_payment' => SupplierPayment::class,
            'sales_order' => SalesOrder::class,
            'delivery_note' => DeliveryNote::class,
            'sales_invoice' => SalesInvoice::class,
            'customer_payment' => CustomerPayment::class,
        ]);
    }
}
