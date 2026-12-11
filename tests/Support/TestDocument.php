<?php

namespace Tests\Support;

use App\Kernel\Document\Document;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

/**
 * Jenis dokumen khusus tes, supaya Kernel bisa diuji sebelum ada modul dokumen sungguhan.
 * Turunannya jenis yang sama, cukup untuk menguji document flow.
 */
class TestDocument extends Document
{
    protected $table = 'test_documents';

    protected $guarded = [];

    public static function install(): void
    {
        // Satu CREATE TEMPORARY tanpa ALTER: MySQL tidak melakukan implicit commit, jadi transaksi RefreshDatabase tetap utuh.
        DB::statement('CREATE TEMPORARY TABLE test_documents (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            number VARCHAR(40) NOT NULL UNIQUE,
            status VARCHAR(20) NOT NULL,
            posting_date DATE NOT NULL,
            amended_from_id BIGINT UNSIGNED NULL,
            source_type VARCHAR(255) NULL,
            source_id BIGINT UNSIGNED NULL,
            created_by BIGINT UNSIGNED NOT NULL,
            submitted_at TIMESTAMP NULL,
            submitted_by BIGINT UNSIGNED NULL,
            cancelled_at TIMESTAMP NULL,
            cancelled_by BIGINT UNSIGNED NULL,
            note VARCHAR(255) NULL,
            created_at TIMESTAMP NULL,
            updated_at TIMESTAMP NULL
        )');

        Relation::morphMap(['test_document' => self::class]);

        config(['aramu_permissions.documents.test_document' => [
            'label' => 'Dokumen Uji',
            'prefix' => 'TST',
            'next' => 'test_document',
            'view' => ['manajer', 'pengadaan'],
            'create' => ['pengadaan'],
            'submit' => ['manajer'],
            'cancel' => ['manajer'],
        ]]);

        foreach (['view', 'create', 'submit', 'cancel'] as $action) {
            Permission::findOrCreate("test_document.{$action}");
        }
    }
}
