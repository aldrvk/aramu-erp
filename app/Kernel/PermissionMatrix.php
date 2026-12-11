<?php

namespace App\Kernel;

use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Menurunkan daftar izin per peran dari config/aramu_permissions.php.
 * Dipakai RolePermissionSeeder (spatie) dan pesan penolakan akses, supaya keduanya tidak bisa berbeda.
 */
class PermissionMatrix
{
    /** @return array<string, list<string>> peran => izin */
    public static function grants(): array
    {
        $config = config('aramu_permissions');
        $grants = array_fill_keys(array_keys($config['roles']), []);

        foreach ($config['documents'] as $doc => $def) {
            foreach ($config['actions'] as $action) {
                foreach ($def[$action] as $role) {
                    $grants[$role][] = "{$doc}.{$action}";
                }
            }
        }

        foreach ($config['pages'] as $page => $def) {
            foreach ($def['view'] as $role) {
                $grants[$role][] = "{$page}.view";
            }
        }

        foreach ($config['extra'] as $name => $roles) {
            foreach ($roles as $role) {
                $grants[$role][] = $name;
            }
        }

        return array_map(fn (array $p) => array_values(array_unique($p)), $grants);
    }

    /** @return list<string> */
    public static function all(): array
    {
        return array_values(array_unique(array_merge(...array_values(self::grants()))));
    }

    /** @return list<string> */
    public static function for(string $role): array
    {
        return self::grants()[$role] ?? throw new \InvalidArgumentException("Peran tidak dikenal: {$role}");
    }

    /** Izin tunggal sebagai hasil otorisasi: ditolak 403 dengan pesan bisnis. */
    public static function inspect(?User $user, string $permission): Response
    {
        return $user?->can($permission)
            ? Response::allow()
            : Response::denyWithStatus(403, self::denial($permission));
    }

    /** Pesan penolakan dalam bahasa bisnis, beserta peran yang berwenang. */
    public static function denial(string $permission): string
    {
        [$subject, $action] = explode('.', $permission, 2);
        $label = config("aramu_permissions.documents.{$subject}.label") ?? config("aramu_permissions.pages.{$subject}.label");
        $verb = match ($action) {
            'view' => 'membuka',
            'create' => 'membuat',
            'submit' => 'memfinalkan',
            'cancel' => 'membatalkan',
            'manage' => 'mengelola',
            default => throw new \InvalidArgumentException("Aksi izin tidak dikenal: {$permission}"),
        };

        return "Anda tidak memiliki akses untuk {$verb} {$label}. Peran yang berwenang: ".self::roleNames($permission).'.';
    }

    /** Nama pendek peran yang memegang izin ini, dipisah koma. */
    public static function roleNames(string $permission): string
    {
        $roles = array_keys(array_filter(self::grants(), fn (array $granted) => in_array($permission, $granted, true)));

        return implode(', ', array_map(fn (string $role) => __("roles.{$role}.short"), $roles));
    }
}
