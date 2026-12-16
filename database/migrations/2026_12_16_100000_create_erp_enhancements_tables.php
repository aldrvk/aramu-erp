<?php

use App\Kernel\Document\DocumentSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->decimal('min_stock', 18, 4)->default(0)->after('selling_price');
        });

        Schema::create('uom_conversions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_uom_id')->constrained('uoms');
            $table->foreignId('to_uom_id')->constrained('uoms');
            $table->decimal('factor', 18, 4);
            $table->timestamps();
            $table->unique(['from_uom_id', 'to_uom_id']);
        });

        foreach (['goods_receipts', 'delivery_notes', 'production_entries'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('warehouse_id')->nullable()->after('posting_date')->constrained('warehouses');
            });
        }

        Schema::create('sales_returns', function (Blueprint $table) {
            $table->id();
            DocumentSchema::columns($table);
            $table->foreignId('customer_id')->constrained();
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses');
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->decimal('tax', 18, 2)->default(0);
            $table->decimal('total', 18, 2)->default(0);
            $table->string('reason')->nullable();
            $table->timestamps();
        });

        Schema::create('sales_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_return_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained();
            $table->foreignId('batch_id')->constrained();
            $table->decimal('qty', 18, 4);
            $table->decimal('rate', 18, 2);
            $table->decimal('amount', 18, 2);
        });

        Schema::create('purchase_returns', function (Blueprint $table) {
            $table->id();
            DocumentSchema::columns($table);
            $table->foreignId('supplier_id')->constrained();
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses');
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->decimal('tax', 18, 2)->default(0);
            $table->decimal('total', 18, 2)->default(0);
            $table->string('reason')->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_return_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained();
            $table->foreignId('batch_id')->constrained();
            $table->decimal('qty', 18, 4);
            $table->decimal('rate', 18, 2);
            $table->decimal('amount', 18, 2);
        });

        Schema::create('customer_payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sales_invoice_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 18, 2);
            $table->timestamps();
            $table->unique(['customer_payment_id', 'sales_invoice_id'], 'cp_alloc_unique');
        });

        Schema::create('supplier_payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('purchase_invoice_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 18, 2);
            $table->timestamps();
            $table->unique(['supplier_payment_id', 'purchase_invoice_id'], 'sp_alloc_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_payment_allocations');
        Schema::dropIfExists('customer_payment_allocations');
        Schema::dropIfExists('purchase_return_items');
        Schema::dropIfExists('purchase_returns');
        Schema::dropIfExists('sales_return_items');
        Schema::dropIfExists('sales_returns');

        foreach (['goods_receipts', 'delivery_notes', 'production_entries'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('warehouse_id');
            });
        }

        Schema::dropIfExists('uom_conversions');
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn('min_stock');
        });
    }
};
