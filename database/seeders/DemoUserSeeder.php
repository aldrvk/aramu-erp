<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Satu akun demo per peran, sesuai kebiasaan bukti screenshot (nama akun terlihat di pojok layar).
 * Email: demo.<peran>@aramu.test, kata sandi: password. Hanya untuk localhost.
 */
class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('aramu_permissions.roles') as $role => $label) {
            $user = User::updateOrCreate(
                ['email' => "demo.{$role}@aramu.test"],
                ['name' => "demo.{$role}", 'password' => Hash::make('password'), 'email_verified_at' => now()],
            );
            $user->syncRoles([$role]);
        }
    }
}
