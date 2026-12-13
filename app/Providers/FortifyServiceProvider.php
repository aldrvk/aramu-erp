<?php

namespace App\Providers;

use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Models\User;
use App\Modules\Inventory\Enums\ItemType;
use App\Modules\Inventory\Models\Item;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Contracts\PasswordUpdateResponse;
use Laravel\Fortify\Contracts\ProfileInformationUpdatedResponse;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->instance(ProfileInformationUpdatedResponse::class, new class implements ProfileInformationUpdatedResponse
        {
            public function toResponse($request): RedirectResponse
            {
                return Inertia::flash('toast', ['kind' => 'success', 'message' => 'Profil disimpan.'])->back();
            }
        });

        $this->app->instance(PasswordUpdateResponse::class, new class implements PasswordUpdateResponse
        {
            public function toResponse($request): RedirectResponse
            {
                return Inertia::flash('toast', ['kind' => 'success', 'message' => 'Kata sandi diganti. Pakai sandi baru saat masuk berikutnya.'])->back();
            }
        });
    }

    public function boot(): void
    {
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);

        Fortify::loginView(fn (): Response => Inertia::render('auth/Login', [
            'facts' => [
                'products' => Item::where('item_type', ItemType::FinishedGood->value)->count(),
                'lines' => Item::where('item_type', ItemType::FinishedGood->value)->whereNotNull('product_line')->distinct('product_line')->count('product_line'),
                'documents' => count(config('aramu_permissions.documents')),
                'roles' => count(config('aramu_permissions.roles')),
            ],
            'demo' => app()->environment('local') ? ['password' => DemoUserSeeder::PASSWORD, 'accounts' => $this->demoAccounts()] : null,
        ]));

        Fortify::authenticateUsing(function (Request $request): ?User {
            $user = User::where('email', $request->string('email'))->first();

            if (! $user || ! Hash::check($request->string('password'), $user->password)) {
                return null;
            }

            if (! $user->is_active) {
                throw ValidationException::withMessages(['email' => __('auth.inactive')]);
            }

            return $user;
        });
    }

    /**
     * Akun demo yang ada dan aktif di database, urut sesuai peran di config.
     *
     * @return list<array{email: string, label: string|null, initials: string}>
     */
    private function demoAccounts(): array
    {
        $emails = array_map(DemoUserSeeder::email(...), array_keys(config('aramu_permissions.roles')));
        $users = User::with('roles')->whereIn('email', $emails)->where('is_active', true)->get()->keyBy('email');

        $accounts = [];
        foreach ($emails as $email) {
            if ($user = $users->get($email)) {
                $profile = $user->profile();
                $accounts[] = ['email' => $email, 'label' => $profile['roleLabel'], 'initials' => $profile['initials']];
            }
        }

        return $accounts;
    }
}
