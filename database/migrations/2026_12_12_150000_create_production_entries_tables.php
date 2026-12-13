<?php

use App\Kernel\Document\DocumentSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_entries', function (Blueprint $table) {
            $table->id();
            DocumentSchema::columns($table);
            $table->foreignId('item_id')->constrained();
            $table->foreignId('batch_id')->nullable()->constrained();
            $table->string('batch_code', 60);
            $table->decimal('qty', 18, 4);
            $table->decimal('total_cost', 18, 2)->default(0);
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('production_entry_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_entry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained();
            $table->decimal('qty', 18, 4);
            $table->decimal('cost', 18, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_entry_items');
        Schema::dropIfExists('production_entries');
    }
};
