<?php

namespace App\Kernel\Document;

use App\Kernel\Enums\DocStatus;
use App\Kernel\NamingSeries;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Dasar semua dokumen transaksi. Nomor dan status Draf diisi saat dokumen pertama kali disimpan.
 * Perubahan status hanya lewat DocumentLifecycle.
 *
 * @property int $id
 * @property string $number
 * @property DocStatus $status
 * @property int|null $amended_from_id
 */
abstract class Document extends Model
{
    abstract public function numberPrefix(): string;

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
