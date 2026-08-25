<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);

        $middleware->web(append: [
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\HandleInertiaRequests::class,
        ]);

        $middleware->redirectGuestsTo('/login');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );

        $exceptions->render(function (\Throwable $e, Request $request) {
            // Se for API, mantemos o comportamento padrão (JSON)
            if ($request->is('api/*') || $request->wantsJson()) {
                return null;
            }

            $status = 500;
            if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                $status = $e->getStatusCode();
            } elseif ($e instanceof \Illuminate\Auth\Access\AuthorizationException) {
                $status = 403;
            } elseif ($e instanceof \Illuminate\Session\TokenMismatchException) {
                $status = 419;
            }

            if (in_array($status, [403, 404, 405, 419, 429, 500, 503])) {
                if ($status === 403) {
                    $msg = $e->getMessage() === 'This action is unauthorized.' ? 'Acesso negado.' : $e->getMessage();
                    return \Inertia\Inertia::render('AccessDenied', ['message' => $msg])
                        ->toResponse($request)
                        ->setStatusCode($status);
                }

                // Em ambiente local, não interceptamos 500 para permitir ver o Whoops
                if ($status === 500 && config('app.debug')) {
                    return null;
                }

                return \Inertia\Inertia::render('Errors/Error', ['status' => $status])
                    ->toResponse($request)
                    ->setStatusCode($status);
            }

            return null;
        });
    })->create();
