<?php

namespace App\Http\Controllers;

use App\Kernel\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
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
                'label' => $label,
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
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'active' => (bool) $u->is_active,
                'roleKey' => $roleKey,
                'role' => $roleKey ? ($roleConfig[$roleKey] ?? $roleKey) : null,
                'description' => $roleKey ? __("roles.{$roleKey}.intro") : null,
            ];
        })->values();

        return Inertia::render('system/Access', [
            'roles' => $roles,
            'matrix' => $matrix,
            'users' => $users,
            'canManage' => $request->user()->can('users.manage'),
        ]);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $this->requirePermission('users.manage');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'max:100'],
            'role' => ['required', Rule::in(array_keys(config('aramu_permissions.roles')))],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'is_active' => true,
        ]);
        $user->syncRoles([$data['role']]);

        AuditLog::record($request->user(), 'user_created', $user->email, "Membuat akun {$user->email} dengan peran {$data['role']}", 'user', $user->id);

        Inertia::flash('toast', ['kind' => 'success', 'message' => "Akun {$user->email} berhasil dibuat."]);

        return to_route('access');
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $this->requirePermission('users.manage');

        $data = $request->validate([
            'role' => ['required', Rule::in(array_keys(config('aramu_permissions.roles')))],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($user->id === $request->user()->id && ! $data['is_active']) {
            Inertia::flash('toast', ['kind' => 'error', 'message' => 'Anda tidak bisa menonaktifkan akun sendiri.']);

            return to_route('access');
        }

        $isActive = (bool) $data['is_active'];
        $user->update(['is_active' => $isActive]);
        $user->syncRoles([$data['role']]);

        // Putus sesi aktif dan rotasi remember token saat akun dinonaktifkan.
        if (! $isActive) {
            $user->forceFill(['remember_token' => Str::random(60)])->save();
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
        }

        $state = $isActive ? 'aktif' : 'nonaktif';
        AuditLog::record($request->user(), 'user_updated', $user->email, "Memperbarui {$user->email}: peran {$data['role']}, status {$state}", 'user', $user->id);

        Inertia::flash('toast', ['kind' => 'success', 'message' => "Akun {$user->email} diperbarui."]);

        return to_route('access');
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $this->requirePermission('users.manage');

        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'max:100'],
        ]);

        $user->forceFill([
            'password' => Hash::make($data['password']),
            'remember_token' => Str::random(60),
        ])->save();

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        AuditLog::record($request->user(), 'user_updated', $user->email, "Mereset kata sandi {$user->email}", 'user', $user->id);
        Inertia::flash('toast', ['kind' => 'success', 'message' => "Kata sandi {$user->email} berhasil direset."]);

        return to_route('access');
    }
}
