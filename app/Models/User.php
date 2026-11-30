<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Profil yang dikirim ke React. Satu akun memegang satu peran (lihat DemoUserSeeder),
     * jadi peran pertama dipakai sebagai label di header.
     *
     * @return array{name: string, email: string, role: string|null, roleLabel: string|null, initials: string}
     */
    public function profile(): array
    {
        $role = $this->getRoleNames()->first();

        return [
            'name' => $this->name,
            'email' => $this->email,
            'role' => $role,
            'roleLabel' => $role ? config("aramu_permissions.roles.{$role}") : null,
            'initials' => $role ? __("roles.{$role}.initials") : mb_strtoupper(mb_substr($this->name, 0, 2)),
        ];
    }
}
