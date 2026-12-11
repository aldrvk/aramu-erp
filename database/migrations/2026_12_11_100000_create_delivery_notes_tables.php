<?php

use App\Kernel\Document\DocumentSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_notes', function (Blueprint $table) {
            $table->id();
            DocumentSchema::columns($table);
            $table->foreignId('customer_id')->constrained();
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        // Bets yang keluar tidak disimpan di sini: FEFO memilihnya saat difinalkan dan hasilnya ada di stock_ledger_entries.
        Schema::create('delivery_note_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_note_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sales_order_item_id')->constrained();
            $table->foreignId('item_id')->constrained();
            $table->decimal('qty', 18, 4);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_note_items');
        Schema::dropIfExists('delivery_notes');
    }
};
