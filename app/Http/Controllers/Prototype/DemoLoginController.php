<?php

namespace App\Http\Controllers\Prototype;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChooseRoleRequest;
use App\Prototype\DemoSession;
use App\Prototype\Screens;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class DemoLoginController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('auth/ChooseRole', ['roles' => Screens::roleCards()]);
    }

    public function store(ChooseRoleRequest $request, DemoSession $demo): RedirectResponse
    {
        $demo->start($request->validated('role'));

        return redirect()->route('home');
    }

    public function destroy(DemoSession $demo): RedirectResponse
    {
        $demo->end();

        return redirect()->route('login');
    }
}
