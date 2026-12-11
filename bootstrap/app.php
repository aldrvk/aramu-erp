<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Kernel\RuleViolation;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [HandleInertiaRequests::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Penolakan aturan dokumen dari Kernel dijawab 409 dengan pesannya.
        $exceptions->map(fn (RuleViolation $e) => new ConflictHttpException($e->getMessage(), $e));

        // Error 500 tetap memakai halaman debug Laravel selama APP_DEBUG menyala, supaya stack trace terlihat.
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $status = $response->getStatusCode();

            // Aksi yang ditolak tetap di halaman yang sama, dengan alasan di toast.
            if ($status === 409 && ! $request->isMethod('GET') && $e instanceof HttpExceptionInterface) {
                Inertia::flash('toast', ['kind' => 'error', 'message' => $e->getMessage()]);

                return back();
            }

            if (! in_array($status, [403, 404, 409, 419, 500, 503], true) || ($status >= 500 && config('app.debug'))) {
                return $response;
            }

            return Inertia::render('Error', [
                'status' => $status,
                'reason' => $e instanceof HttpExceptionInterface && $status < 500 ? $e->getMessage() : '',
            ])->toResponse($request)->setStatusCode($status);
        });
    })->create();
