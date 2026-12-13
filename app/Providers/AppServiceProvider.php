<?php

namespace App\Providers;

use App\Kernel\Document\Document;
use App\Kernel\Document\DocumentPolicy;
use App\Modules\Inventory\Models\StockAdjustment;
use App\Modules\Manufacturing\Models\Bom;
use App\Modules\Manufacturing\Models\ProductionEntry;
use App\Modules\Manufacturing\Models\QualityCheck;
use App\Modules\Manufacturing\Models\WorkOrder;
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
            'bom' => Bom::class,
            'work_order' => WorkOrder::class,
            'production_entry' => ProductionEntry::class,
            'quality_check' => QualityCheck::class,
            'sales_order' => SalesOrder::class,
            'delivery_note' => DeliveryNote::class,
            'sales_invoice' => SalesInvoice::class,
            'customer_payment' => CustomerPayment::class,
            'stock_adjustment' => StockAdjustment::class,
        ]);
    }
}
