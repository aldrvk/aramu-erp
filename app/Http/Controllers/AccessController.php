<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccessController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $this->requirePermission('users.view');

        $roleConfig = config('aramu_permissions.roles');
        $roles = [];
        foreach ($roleConfig as $key => $label) {
            $roles[] = [
                'key' => $key,
                'short' => __("roles.{$key}.short") !== "roles.{$key}.short" ? __("roles.{$key}.short") : $label,
            ];
        }

        $matrix = [];
        $codeMap = ['view' => 'L', 'create' => 'B', 'submit' => 'F', 'cancel' => 'C'];
        foreach (config('aramu_permissions.documents') as $meta) {
            $cells = [];
            foreach (array_keys($roleConfig) as $role) {
                $letters = '';
                foreach ($codeMap as $action => $letter) {
                    if (in_array($role, $meta[$action] ?? [], true)) {
                        $letters .= $letter;
                    }
                }
                $cells[] = $letters;
            }
            $matrix[] = ['label' => $meta['label'], 'cells' => $cells];
        }

        foreach (config('aramu_permissions.pages') as $meta) {
            $cells = array_map(
                fn (string $role) => in_array($role, $meta['view'] ?? [], true) ? 'L' : '',
                array_keys($roleConfig),
            );
            $matrix[] = ['label' => $meta['label'], 'cells' => $cells];
        }

        $users = User::with('roles')->orderBy('email')->get()->map(function (User $u) use ($roleConfig) {
            $roleKey = $u->getRoleNames()->first();

            return [
                'email' => $u->email,
                'active' => (bool) $u->is_active,
                'role' => $roleKey ? ($roleConfig[$roleKey] ?? $roleKey) : null,
                'description' => $roleKey ? __("roles.{$roleKey}.intro") : null,
            ];
        })->values();

        return Inertia::render('system/Access', [
            'roles' => $roles,
            'matrix' => $matrix,
            'users' => $users,
        ]);
    }
}
