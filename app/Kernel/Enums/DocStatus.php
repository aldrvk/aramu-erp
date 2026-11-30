<?php

namespace App\Kernel\Enums;

/**
 * Siklus dokumen transaksi (pola submit/cancel ERPNext).
 * Draft bebas diubah. Submitted terkunci dan sudah menulis ke ledger.
 * Cancelled menambah baris pembalik. Perbaikan lewat Amend: dokumen baru, bukan perubahan status.
 */
enum DocStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Submitted => 'Final',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return match ($this) {
            self::Draft => $to === self::Submitted,
            self::Submitted => $to === self::Cancelled,
            self::Cancelled => false,
        };
    }

    public function isEditable(): bool
    {
        return $this === self::Draft;
    }

    /**
     * Aksi yang sah per status. Dipakai Policy dan tombol di React.
     *
     * @return list<'create'|'submit'|'cancel'|'next'|'amend'>
     */
    public function allowedActions(): array
    {
        return match ($this) {
            self::Draft => ['create', 'submit'],
            self::Submitted => ['cancel', 'next'],
            self::Cancelled => ['amend'],
        };
    }
}
