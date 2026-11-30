<?php

namespace App\Http\Middleware;

use App\Prototype\DemoSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDemoRole
{
    public function handle(Request $request, Closure $next): Response
    {
        if ((new DemoSession($request))->role() === null) {
            return redirect()->route('login');
        }

        return $next($request);
    }
}
