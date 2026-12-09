<?php

namespace App\Kernel\Document;

use App\Kernel\PermissionMatrix;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Gate;

/**
 * Tombol aksi untuk halaman dokumen. Hanya aksi yang sah untuk status dokumen yang dikirim.
 * Tanpa izin: React mengunci tombol dengan lockedHint. Ada izin tetapi aturan dokumen menolak: blockedReason.
 */
final class DocumentActions
{
    /**
     * @param  Closure(string): string  $url  kunci aksi => URL POST
     * @return list<array<string, mixed>>
     */
    public static function for(User $user, Document $document, Closure $url): array
    {
        $type = $document->documentType();
        $next = config("aramu_permissions.documents.{$type}.next");
        $actions = [];

        foreach ($document->status->allowedActions() as $action) {
            if ($action === 'next' && ! $next) {
                continue;
            }

            [$key, $label, $variant, $permission, $hint, $ability] = match ($action) {
                'create' => ['save', 'Simpan draf', 'default', "{$type}.create", null, 'update'],
                'submit' => ['submit', 'Finalkan', 'primary', "{$type}.submit", 'Mengunci dokumen', 'submit'],
                'cancel' => ['cancel', 'Batalkan', 'danger', "{$type}.cancel", 'Menambah baris pembalik', 'cancel'],
                'amend' => ['amend', 'Buat revisi (amend)', 'primary', "{$type}.create", 'Draf baru bernomor -1', 'amend'],
                'next' => ['next', 'Buat '.config("aramu_permissions.documents.{$next}.label"), 'primary', "{$next}.create", 'Isi disalin otomatis', null],
            };

            $blocked = $ability && $user->can($permission) ? Gate::forUser($user)->inspect($ability, $document) : null;

            $actions[] = [
                'key' => $key,
                'label' => $label,
                'variant' => $variant,
                'permission' => $permission,
                'hint' => $hint,
                'lockedHint' => 'Butuh peran '.PermissionMatrix::roleNames($permission),
                'blockedReason' => $blocked?->denied() ? $blocked->message() : null,
                'url' => $url($key),
            ];
        }

        return $actions;
    }
}
