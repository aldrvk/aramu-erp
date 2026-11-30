<?php

use App\Kernel\PermissionMatrix;
use App\Models\User;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

it('mengalihkan pengunjung tanpa login ke halaman masuk', function () {
    $this->get('/')->assertRedirect('/login');
    $this->get('/documents/sales_order')->assertRedirect('/login');
    $this->get('/profil')->assertRedirect('/login');
});

it('menampilkan form masuk', function () {
    $this->get('/login')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('auth/Login')
        ->where('facts.documents', 13)
        ->where('facts.roles', 8));
});

it('masuk dengan email dan sandi yang benar', function () {
    $user = User::factory()->create(['email' => 'staf@aramu.test']);

    $this->post('/login', ['email' => 'staf@aramu.test', 'password' => 'password'])->assertRedirect('/');

    $this->assertAuthenticatedAs($user);
});

it('menolak sandi yang salah tanpa membocorkan alasannya', function () {
    User::factory()->create(['email' => 'staf@aramu.test']);

    $this->post('/login', ['email' => 'staf@aramu.test', 'password' => 'salah'])
        ->assertSessionHasErrors(['email' => __('auth.failed')]);

    $this->assertGuest();
});

it('membatasi percobaan masuk setelah lima kali gagal', function () {
    User::factory()->create(['email' => 'staf@aramu.test']);

    foreach (range(1, 5) as $attempt) {
        $this->post('/login', ['email' => 'staf@aramu.test', 'password' => 'salah']);
    }

    $this->post('/login', ['email' => 'staf@aramu.test', 'password' => 'password'])
        ->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toStartWith('Terlalu banyak percobaan masuk.');
    $this->assertGuest();
});

it('menolak akun yang dinonaktifkan walaupun sandinya benar', function () {
    User::factory()->inactive()->create(['email' => 'lama@aramu.test']);

    $this->post('/login', ['email' => 'lama@aramu.test', 'password' => 'password'])
        ->assertSessionHasErrors(['email' => __('auth.inactive')]);

    $this->assertGuest();
});

it('keluar lalu kembali ke halaman masuk', function () {
    $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/');

    $this->assertGuest();
    $this->get('/')->assertRedirect('/login');
});

it('membuka halaman profil', function () {
    $user = User::factory()->create(['name' => 'Rina', 'email' => 'rina@aramu.test']);

    $this->actingAs($user)->get('/profil')->assertInertia(fn (Assert $page) => $page
        ->component('account/Profile')
        ->where('auth.user.name', 'Rina')
        ->where('auth.user.email', 'rina@aramu.test'));
});

it('menyimpan perubahan nama dan email profil', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->from('/profil')
        ->put('/user/profile-information', ['name' => 'Rina Gudang', 'email' => 'rina@aramu.test'])
        ->assertRedirect('/profil')
        ->assertInertiaFlash('toast.kind', 'success');

    expect($user->fresh())->name->toBe('Rina Gudang')->email->toBe('rina@aramu.test');
});

it('menolak email profil yang sudah dipakai akun lain', function () {
    User::factory()->create(['email' => 'dipakai@aramu.test']);
    $user = User::factory()->create();

    $this->actingAs($user)->put('/user/profile-information', ['name' => 'Rina', 'email' => 'dipakai@aramu.test'])
        ->assertSessionHasErrorsIn('updateProfileInformation', 'email');
});

it('mengganti sandi setelah sandi lama dicocokkan', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->put('/user/password', [
        'current_password' => 'salah',
        'password' => 'sandi-baru-123',
        'password_confirmation' => 'sandi-baru-123',
    ])->assertSessionHasErrorsIn('updatePassword', 'current_password');

    $this->actingAs($user)->put('/user/password', [
        'current_password' => 'password',
        'password' => 'sandi-baru-123',
        'password_confirmation' => 'sandi-baru-123',
    ])->assertSessionHasNoErrors();

    expect(Hash::check('sandi-baru-123', $user->fresh()->password))->toBeTrue();
});

it('tidak menampilkan daftar akun demo di luar lingkungan lokal', function () {
    $this->seed([RolePermissionSeeder::class, DemoUserSeeder::class]);

    $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('demo', null));
});

it('menampilkan akun demo aktif di lingkungan lokal', function () {
    $this->seed([RolePermissionSeeder::class, DemoUserSeeder::class]);
    User::where('email', 'demo.admin@aramu.test')->update(['is_active' => false]);
    app()->detectEnvironment(fn () => 'local');

    $this->get('/login')->assertInertia(fn (Assert $page) => $page
        ->where('demo.password', 'password')
        ->has('demo.accounts', 7)
        ->where('demo.accounts.0.email', 'demo.manajer@aramu.test')
        ->where('demo.accounts.0.label', 'Manajer / Pimpinan'));
});

it('memberi setiap akun demo hanya izin perannya', function () {
    $this->seed([RolePermissionSeeder::class, DemoUserSeeder::class]);

    foreach (array_keys(config('aramu_permissions.roles')) as $role) {
        $user = User::where('email', "demo.{$role}@aramu.test")->firstOrFail();
        $permissions = $this->actingAs($user)->get('/')->assertOk()->inertiaProps('auth.permissions');

        expect($permissions)->toEqualCanonicalizing(PermissionMatrix::for($role), $role);
        expect($user->profile()['role'])->toBe($role);
    }
});

it('seeder utama membuat peran dan akun demo tanpa akun contoh bawaan', function () {
    $this->seed();

    expect(User::count())->toBe(count(config('aramu_permissions.roles')))
        ->and(User::where('email', 'test@example.com')->exists())->toBeFalse();
});
