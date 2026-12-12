<?php

namespace App\Kernel\Document;

use App\Kernel\Enums\DocStatus;
use App\Kernel\NamingSeries;
use App\Kernel\Voucher;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;

/**
 * Dasar semua dokumen transaksi. Nomor dan status Draf diisi saat dokumen pertama kali disimpan.
 * Perubahan status hanya lewat DocumentLifecycle.
 *
 * Jenis dokumen adalah alias morph map yang sama dengan kunci di config/aramu_permissions.php,
 * misalnya sales_order. Dokumen asal disimpan di source_type dan source_id.
 *
 * @property int $id
 * @property string $number
 * @property DocStatus $status
 * @property Carbon $posting_date
 * @property int|null $amended_from_id
 * @property string|null $source_type
 * @property int|null $source_id
 * @property int $created_by
 * @property int|null $submitted_by
 * @property int|null $cancelled_by
 * @property Carbon|null $submitted_at
 * @property Carbon|null $cancelled_at
 * @property Carbon|null $created_at
 */
abstract class Document extends Model
{
    public function documentType(): string
    {
        return $this->getMorphClass();
    }

    public function numberPrefix(): string
    {
        return config("aramu_permissions.documents.{$this->documentType()}.prefix")
            ?? throw new \LogicException("Jenis dokumen {$this->documentType()} tidak ada di config izin.");
    }

    /** @return MorphTo<Model, $this> */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Dokumen turunan (jenis "next" di config). Kosong selama jenis turunannya belum punya modul.
     *
     * @return Builder<Document>|null
     */
    public function children(): ?Builder
    {
        $next = config("aramu_permissions.documents.{$this->documentType()}.next");
        $class = $next ? Relation::getMorphedModel($next) : null;

        if ($class === null || ! is_a($class, Document::class, true)) {
            return null;
        }

        return $class::query()
            ->where('source_type', $this->documentType())
            ->where('source_id', $this->getKey());
    }

    /**
     * Selama ada turunan final, dokumen ini tidak boleh dibatalkan.
     */
    public function hasSubmittedChildren(): bool
    {
        return (bool) $this->children()?->where('status', DocStatus::Submitted)->exists();
    }

    /**
     * Alasan tombol "Finalkan" terkunci, misalnya dokumen sumbernya sudah dibatalkan.
     */
    public function submitBlockedReason(): ?string
    {
        return null;
    }

    /**
     * Alasan tombol "Buat <dokumen berikutnya>" terkunci, misalnya sisa qty sudah habis.
     * Aturan pasangan (bersisa, pakai ulang, satu-satu) diisi oleh tiap modul.
     */
    public function nextBlockedReason(): ?string
    {
        return null;
    }

    /**
     * PO, SO, BoM, Perintah Produksi, dan Pemeriksaan QC mengembalikan false (business-rules bagian 4).
     */
    public function writesLedger(): bool
    {
        return true;
    }

    public function voucher(?Carbon $postingDate = null): Voucher
    {
        return new Voucher($this->documentType(), $this->number, ($postingDate ?? $this->posting_date)->toDateString());
    }

    protected static function booted(): void
    {
        static::creating(function (Document $document) {
            $document->status ??= DocStatus::Draft;
            $document->posting_date ??= today();
            $document->number ??= NamingSeries::next($document->numberPrefix(), $document->posting_date);
        });
    }

    protected function casts(): array
    {
        return [
            'status' => DocStatus::class,
            'posting_date' => 'date',
            'submitted_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<static, $this> */
    public function amendedFrom(): BelongsTo
    {
        return $this->belongsTo(static::class, 'amended_from_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
