<?php

namespace App\Kernel\Document;

use Illuminate\Database\Schema\Blueprint;

/**
 * Kolom header yang sama di setiap tabel dokumen transaksi.
 * Kolom pengguna tanpa foreign key: akun tidak pernah dihapus, hanya dinonaktifkan.
 */
final class DocumentSchema
{
    public static function columns(Blueprint $table): void
    {
        $table->string('number', 40)->unique();
        $table->string('status', 20)->index();
        $table->date('posting_date')->index();
        $table->unsignedBigInteger('amended_from_id')->nullable()->index();
        $table->nullableMorphs('source');
        $table->foreignId('created_by')->index();
        $table->timestamp('submitted_at')->nullable();
        $table->foreignId('submitted_by')->nullable();
        $table->timestamp('cancelled_at')->nullable();
        $table->foreignId('cancelled_by')->nullable();
    }
}
