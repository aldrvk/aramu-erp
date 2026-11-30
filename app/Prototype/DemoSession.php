<?php

namespace App\Prototype;

use App\Kernel\PermissionMatrix;
use Illuminate\Http\Request;

/**
 * Peran demo yang dipilih di halaman masuk, disimpan di session tanpa tabel users.
 * Pengganti sementara auth + spatie: nanti role() menjadi $user->roles dan can() menjadi $user->can().
 */
class DemoSession
{
    private const KEY = 'demo_role';

    public function __construct(private Request $request) {}

    public function role(): ?string
    {
        $role = $this->request->session()->get(self::KEY);

        return array_key_exists((string) $role, config('aramu_permissions.roles')) ? $role : null;
    }

    public function start(string $role): void
    {
        $this->request->session()->regenerate();
        $this->request->session()->put(self::KEY, $role);
    }

    public function end(): void
    {
        $this->request->session()->forget(self::KEY);
        $this->request->session()->regenerateToken();
    }

    /** @return list<string> */
    public function permissions(): array
    {
        $role = $this->role();

        return $role ? PermissionMatrix::for($role) : [];
    }

    public function screens(): Screens
    {
        return new Screens(new Simulation, $this->permissions());
    }

    public function authorize(string $permission): void
    {
        abort_unless(
            in_array($permission, $this->permissions(), true),
            403,
            "Ditolak: peran ini tidak punya izin {$permission}.",
        );
    }
}
