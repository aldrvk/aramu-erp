<?php

namespace App\Http\Middleware;

use App\Prototype\Screens;
use App\Prototype\Simulation;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => fn () => $user ? [
                'user' => $user->profile(),
                'permissions' => $user->getAllPermissions()->pluck('name')->all(),
            ] : null,
            'navigation' => fn () => $user ? Screens::forUser($user, new Simulation)->navigation() : [],
        ];
    }
}
