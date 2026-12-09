<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gl_entries', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_type', 30);
            $table->string('voucher_number', 40);
            $table->date('posting_date')->index();
            $table->foreignId('account_id')->constrained();
            $table->decimal('debit', 18, 2)->default(0);
            $table->decimal('credit', 18, 2)->default(0);
            $table->boolean('is_reversal')->default(false);
            $table->timestamp('created_at')->nullable();
            $table->index(['voucher_type', 'voucher_number']);
        });

        Schema::create('stock_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_type', 30);
            $table->string('voucher_number', 40);
            $table->date('posting_date')->index();
            $table->foreignId('item_id')->constrained();
            $table->foreignId('warehouse_id')->constrained();
            $table->foreignId('batch_id')->constrained();
            $table->decimal('qty', 18, 4);
            $table->decimal('value', 18, 2);
            $table->decimal('qty_after', 18, 4);
            $table->boolean('is_reversal')->default(false);
            $table->timestamp('created_at')->nullable();
            $table->index(['voucher_type', 'voucher_number']);
            $table->index(['item_id', 'warehouse_id']);
        });

        Schema::create('stock_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained();
            $table->foreignId('warehouse_id')->constrained();
            $table->foreignId('batch_id')->constrained();
            $table->decimal('qty', 18, 4)->default(0);
            $table->decimal('value', 18, 2)->default(0);
            $table->timestamps();
            $table->unique(['warehouse_id', 'batch_id']);
            $table->index(['item_id', 'warehouse_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_balances');
        Schema::dropIfExists('stock_ledger_entries');
        Schema::dropIfExists('gl_entries');
    }
};
