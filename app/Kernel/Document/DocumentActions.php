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
     * @param  Closure(string): string  $url  kunci aksi => URL
     * @param  list<string>  $except  aksi yang belum tersedia di modul ini
     * @return list<array<string, mixed>>
     */
    public static function for(User $user, Document $document, Closure $url, array $except = []): array
    {
        $type = $document->documentType();
        $next = config("aramu_permissions.documents.{$type}.next");
        $actions = [];

        foreach ($document->status->allowedActions() as $action) {
            if (in_array($action, $except, true) || ($action === 'next' && ! $next)) {
                continue;
            }

            [$key, $label, $variant, $permission, $hint, $ability, $method] = match ($action) {
                'create' => ['edit', 'Ubah draf', 'default', "{$type}.create", null, 'update', 'get'],
                'submit' => ['submit', 'Finalkan', 'primary', "{$type}.submit", 'Mengunci dokumen', 'submit', 'post'],
                'cancel' => ['cancel', 'Batalkan', 'danger', "{$type}.cancel", 'Menambah baris pembalik', 'cancel', 'post'],
                'amend' => ['amend', 'Buat revisi (amend)', 'primary', "{$type}.create", 'Draf baru bernomor -1', 'amend', 'post'],
                'next' => ['next', 'Buat '.config("aramu_permissions.documents.{$next}.label"), 'primary', "{$next}.create", 'Isi disalin otomatis', null, 'post'],
            };

            $blocked = match (true) {
                ! $user->can($permission) => null,
                $ability === null => $document->nextBlockedReason(),
                default => Gate::forUser($user)->inspect($ability, $document)->message(),
            };

            $actions[] = [
                'key' => $key,
                'label' => $label,
                'variant' => $variant,
                'permission' => $permission,
                'hint' => $hint,
                'lockedHint' => 'Butuh peran '.PermissionMatrix::roleNames($permission),
                'blockedReason' => $blocked,
                'url' => $url($key),
                'method' => $method,
            ];
        }

        return $actions;
    }
}
