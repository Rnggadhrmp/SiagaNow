<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\EnsureCurrentWebSession;
use App\Http\Middleware\EnsureAdminPermission;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(\App\Http\Middleware\ExhibitionScope::class);
        $middleware->web(append: [EnsureCurrentWebSession::class]);
        $middleware->appendToPriorityList(StartSession::class, EnsureCurrentWebSession::class);
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('admin') || $request->is('admin/*')
            ? route('admin.login')
            : route('login'));
        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
            'active.account' => EnsureActiveAccount::class,
            'admin.permission' => EnsureAdminPermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function ($response) {
            if (request()->is('api/*') && $response->getStatusCode() >= 500) {
                return response()->json([
                    'message' => $response->getStatusCode() === 503
                        ? 'Layanan sementara tidak tersedia. Silakan coba lagi.'
                        : 'Terjadi kesalahan server. Silakan coba lagi.',
                ], $response->getStatusCode(), array_filter([
                    'Retry-After' => $response->headers->get('Retry-After'),
                ]));
            }

            return $response;
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
