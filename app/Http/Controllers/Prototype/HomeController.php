<?php

namespace App\Http\Controllers\Prototype;

use App\Http\Controllers\Controller;
use App\Prototype\DemoSession;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(DemoSession $demo): Response
    {
        return Inertia::render('Home', $demo->screens()->home($demo->role()));
    }
}
