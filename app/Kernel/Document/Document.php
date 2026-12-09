<?php

namespace App\Kernel\Document;

use App\Kernel\Enums\DocStatus;
use App\Kernel\NamingSeries;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;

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
 * @property int|null $amended_from_id
 * @property int $created_by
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
     * Dokumen turunan yang sudah final. Selama ada, dokumen ini tidak boleh dibatalkan.
     */
    public function hasSubmittedChildren(): bool
    {
        $next = config("aramu_permissions.documents.{$this->documentType()}.next");
        $class = $next ? Relation::getMorphedModel($next) : null;

        return $class !== null && $class::query()
            ->where('source_type', $this->documentType())
            ->where('source_id', $this->getKey())
            ->where('status', DocStatus::Submitted)
            ->exists();
    }

    protected static function booted(): void
    {
        static::creating(function (Document $document) {
            $document->status ??= DocStatus::Draft;
            $document->number ??= NamingSeries::next($document->numberPrefix());
        });
    }

    protected function casts(): array
    {
        return [
            'status' => DocStatus::class,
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
