<?php

namespace App\Providers;

use App\Http\Middleware\EnsureCurrentWebSession;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(Login::class, function (Login $event): void {
            if ($event->guard === 'web' && request()->hasSession()) {
                request()->session()->put(EnsureCurrentWebSession::GENERATION, (int) $event->user->auth_session_generation);
            }
        });

        RateLimiter::for('auth-login', fn (Request $request) => $this->authenticationLimits(
            $request, $request->routeIs('api.login') ? 'identifier' : 'email',
        ));
        RateLimiter::for('auth-registration', fn (Request $request) => $this->authenticationLimits($request, 'email'));
    }

    private function authenticationLimits(Request $request, string $field): array
    {
        $reject = static function (Request $request, array $headers) {
            $message = 'Terlalu banyak percobaan. Silakan coba lagi setelah waktu tunggu berakhir.';

            return $request->expectsJson() || $request->is('api/*')
                ? response()->json(['message' => $message], 429, $headers)
                : response($message, 429, $headers + ['Content-Type' => 'text/plain; charset=UTF-8']);
        };

        $secret = (string) config('app.key');
        $ipKey = hash_hmac('sha256', (string) $request->ip(), $secret);
        $limits = [Limit::perMinute(6)->by('ip:'.$ipKey)->response($reject)];
        $input = $request->input($field);
        if (! is_string($input) || strlen($input) > 255) {
            return $limits;
        }

        $identity = trim($input);
        if (str_contains($identity, '@')) {
            $identity = Str::lower($identity);
        } elseif ($field !== 'identifier' || strlen($identity) > 25) {
            return $limits;
        }
        if ($identity !== '') {
            $pairKey = hash_hmac('sha256', $ipKey.'|'.$identity, $secret);
            $limits[] = Limit::perMinute(5)->by('pair:'.$pairKey)->response($reject);
        }

        return $limits;
    }
}
