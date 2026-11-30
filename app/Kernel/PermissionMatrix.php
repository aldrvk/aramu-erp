<?php

namespace App\Kernel;

/**
 * Menurunkan daftar izin per peran dari config/aramu_permissions.php.
 * Dipakai RolePermissionSeeder (spatie) dan sesi demo prototipe, supaya keduanya tidak bisa berbeda.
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
}
