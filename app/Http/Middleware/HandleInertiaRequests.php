<?php

namespace App\Http\Middleware;

use App\Prototype\DemoSession;
use App\Prototype\Screens;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        $demo = new DemoSession($request);
        $role = $demo->role();

        return [
            ...parent::share($request),
            'auth' => fn () => $role ? [
                'user' => Screens::roleProfile($role),
                'permissions' => $demo->permissions(),
            ] : null,
            'navigation' => fn () => $role ? $demo->screens()->navigation() : [],
        ];
    }
}
