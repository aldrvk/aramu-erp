<?php

namespace App\Kernel\Document;

use App\Kernel\AuditLog;
use App\Kernel\Enums\DocStatus;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Satu-satunya jalan untuk mengubah status dokumen.
 * Closure dari Action modul (posting ledger, salin baris) berjalan di transaksi yang sama,
 * jadi kalau closure gagal, perubahan status ikut dibatalkan.
 */
final class DocumentLifecycle
{
    /**
     * @template T of Document
     *
     * @param  T  $document
     * @param  (Closure(T): void)|null  $post
     * @return T
     */
    public function submit(Document $document, User $user, ?Closure $post = null): Document
    {
        return DB::transaction(function () use ($document, $user, $post) {
            $locked = $this->lock($document, 'submit');
            $this->assertPeriodOpen($locked);
            $locked->forceFill([
                'status' => DocStatus::Submitted,
                'submitted_at' => now(),
                'submitted_by' => $user->id,
            ])->save();

            if ($post) {
                $post($locked);
            }

            AuditLog::record($user, 'submitted', $locked->number, "Memfinalkan {$locked->number}", $locked->documentType(), $locked->id);

            return $locked;
        });
    }

    /**
     * @template T of Document
     *
     * @param  T  $document
     * @param  (Closure(T): void)|null  $reverse
     * @return T
     */
    public function cancel(Document $document, User $user, ?Closure $reverse = null): Document
    {
        return DB::transaction(function () use ($document, $user, $reverse) {
            $locked = $this->lock($document, 'cancel');
            $this->assertPeriodOpen($locked);

            if ($locked->hasSubmittedChildren()) {
                throw new InvalidDocumentAction(self::childBlocksCancel($locked));
            }

            $locked->forceFill([
                'status' => DocStatus::Cancelled,
                'cancelled_at' => now(),
                'cancelled_by' => $user->id,
            ])->save();

            if ($reverse) {
                $reverse($locked);
            }

            AuditLog::record($user, 'cancelled', $locked->number, "Membatalkan {$locked->number}", $locked->documentType(), $locked->id);

            return $locked;
        });
    }

    /**
     * Membuat draf baru dari dokumen yang dibatalkan: SO-2026-00001 menjadi SO-2026-00001-1, lalu -2.
     *
     * @template T of Document
     *
     * @param  T  $document
     * @param  (Closure(T $draft, T $source): void)|null  $copyLines
     * @return T
     */
    public function amend(Document $document, User $user, ?Closure $copyLines = null): Document
    {
        return DB::transaction(function () use ($document, $user, $copyLines) {
            $source = $this->lock($document, 'amend');

            if ($source->newQuery()->where('amended_from_id', $source->id)->exists()) {
                throw new InvalidDocumentAction("Dokumen {$source->number} sudah pernah di-amend.");
            }

            $draft = $source->replicate(['status', 'submitted_at', 'submitted_by', 'cancelled_at', 'cancelled_by']);
            $draft->forceFill([
                'number' => $this->amendedNumber($source),
                'status' => DocStatus::Draft,
                'amended_from_id' => $source->id,
                'created_by' => $user->id,
            ])->save();

            if ($copyLines) {
                $copyLines($draft, $source);
            }

            AuditLog::record($user, 'amended', $draft->number, "Membuat revisi {$draft->number} dari {$source->number}", $draft->documentType(), $draft->id);

            return $draft;
        });
    }

    public static function childBlocksCancel(Document $document): string
    {
        $next = config("aramu_permissions.documents.{$document->documentType()}.next");
        $label = config("aramu_permissions.documents.{$next}.label");

        return "{$document->number} tidak bisa dibatalkan karena masih ada {$label} final. Batalkan dokumen turunannya dulu.";
    }

    /**
     * @template T of Document
     *
     * @param  T  $document
     * @return T
     */
    private function lock(Document $document, string $action): Document
    {
        $locked = $document->newQuery()->lockForUpdate()->findOrFail($document->getKey());

        if (! in_array($action, $locked->status->allowedActions(), true)) {
            throw new InvalidDocumentAction(
                "Dokumen {$locked->number} berstatus {$locked->status->label()}, aksi {$action} tidak bisa dijalankan."
            );
        }

        return $locked;
    }

    private function amendedNumber(Document $source): string
    {
        if ($source->amended_from_id === null) {
            return $source->number.'-1';
        }

        $dash = strrpos($source->number, '-');

        return substr($source->number, 0, $dash).'-'.((int) substr($source->number, $dash + 1) + 1);
    }

    private function assertPeriodOpen(Document $document): void
    {
        if (! Schema::hasTable('accounting_periods')) {
            return;
        }

        $closedUntil = DB::table('accounting_periods')->value('closed_until');
        if ($closedUntil && $document->posting_date->toDateString() <= (string) $closedUntil) {
            throw new InvalidDocumentAction(
                "Periode akuntansi sampai {$closedUntil} sudah ditutup. Dokumen bertanggal {$document->posting_date->toDateString()} tidak bisa diposting atau dibatalkan."
            );
        }
    }
}
