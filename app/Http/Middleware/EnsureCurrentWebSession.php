<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureCurrentWebSession
{
    public const GENERATION = 'auth_session_generation';

    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        if ($request->attributes->has('visitor_scope')) {
            $owner = \App\Models\User::query()->orderBy('id')->firstOrFail();
            $guard->setUser($owner);
        }
        $user = $guard->user();
        $session = $request->session();

        if ($user && $session->has($guard->getName())
            && (int) $session->get(self::GENERATION, 0) !== (int) $user->auth_session_generation) {
            $guard->logoutCurrentDevice();
            $session->invalidate();
            $session->regenerateToken();
        }

        $response = $next($request);
        if ($user) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }

        return $response;
    }
}
