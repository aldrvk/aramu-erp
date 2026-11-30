<?php

namespace App\Http\Controllers\Prototype;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends PrototypeController
{
    public function __invoke(Request $request): Response
    {
        return Inertia::render('Home', $this->screens($request)->home($request->user()->getRoleNames()->first()));
    }
}
