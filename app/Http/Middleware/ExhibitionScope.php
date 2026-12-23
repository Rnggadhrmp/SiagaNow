<?php

namespace App\Http\Middleware;

use App\Services\VisitorFixture;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

final class ExhibitionScope
{
    private const COOKIE = 'sn_exhibition_v4';

    public static function enabled(): bool
    {
        return defined('SIAGANOW_EXHIBITION_ROUTER')
            || (app()->environment('testing') && config('siaganow.test_visitors') === true);
    }

    public function handle(Request $request, Closure $next): Response
    {
        $start = $request->is('api/visitor/login') && $request->isMethod('POST');
        $bearer = $request->bearerToken() ?? '';
        $mobile = str_starts_with($bearer, 'v4.');
        $id = $request->cookies->get(self::COOKIE);
        if (! $start && ! $mobile && $id === null) {
            return $next($request);
        }
        abort_unless(self::enabled(), 404);
        $root = storage_path('app/private/visitor-v4');
        if ($start) {
            $client = $request->header('X-SiagaNow-Mode');
            abort_unless($request->isJson() && in_array($client, ['browser', 'android'], true)
                && $bearer === '' && (! $request->headers->has('Origin')
                    || $request->header('Origin') === $request->getSchemeAndHttpHost()), 403);
            $mobile = $client === 'android';
            $id = bin2hex(random_bytes(32));
        } elseif ($mobile) {
            abort_unless($request->is('api/*') && preg_match('/^v4\.([a-f0-9]{64})\.(.+)$/D', $bearer, $parts), 401);
            $id = $parts[1];
            $request->headers->set('Authorization', 'Bearer '.$parts[2]);
        } else {
            abort_if($bearer !== '', 403);
        }
        abort_unless(is_string($id) && preg_match('/^[a-f0-9]{64}$/D', $id), 401);
        // The transport is part of the scope. A mobile credential can never log in to the web guard.
        $scope = hash('sha256', ($mobile ? 'android' : 'browser').$id);
        $dir = $root.'/'.$scope;
        $db = $dir.'/account.sqlite';
        if ($start) {
            abort_unless(is_file($root.'/blank.sqlite'), 503);
            foreach (glob($root.'/*', GLOB_ONLYDIR) as $old) {
                if (preg_match('/^[a-f0-9]{64}$/D', basename($old)) && ! is_link($old)
                    && filemtime($old) < time() - 7200) {
                    File::deleteDirectory($old);
                }
            }
            abort_unless(mkdir($dir, 0700) && copy($root.'/blank.sqlite', $db), 503);
        } elseif (! is_file($db) || ! is_file($dir.'/active') || filemtime($dir) < time() - 3600) {
            return $request->is('api/*')
                ? response()->json(['message' => 'Sesi pengunjung berakhir.'], 401)
                : redirect('/login')->withoutCookie(self::COOKIE);
        }
        abort_if($request->is('admin', 'admin/*', 'api/ai/*', 'api/flood-detections', 'api/login', 'api/register', 'login', 'register'), 403);
        $request->attributes->set('visitor_scope', substr($scope, 0, 16));
        config([
            'database.default' => 'visitor',
            'database.connections' => ['visitor' => ['driver' => 'sqlite', 'database' => $db,
                'foreign_key_constraints' => true, 'busy_timeout' => 4000]],
            'session.driver' => 'file', 'session.cookie' => 'sn_session_'.substr($scope, 0, 16),
            'session.files' => $dir.'/sessions',
            'cache.default' => 'array', 'cache.limiter' => 'file',
            'filesystems.disks.local.root' => $dir.'/private',
            'filesystems.disks.public.root' => $dir.'/uploads',
            'services.yolo_reports.enabled' => false, 'mail.default' => 'array',
            'queue.default' => 'null', 'broadcasting.default' => 'null',
        ]);
        File::ensureDirectoryExists($dir.'/sessions', 0700);
        abort_unless(DB::connection()->getDriverName() === 'sqlite'
            && realpath(DB::connection()->getDatabaseName()) === realpath($db), 503);
        if ($start) {
            $user = DB::transaction(fn () => VisitorFixture::seed());
            $token = $mobile ? $user->createToken('Pengunjung', ['mobile'], now()->addHour()) : null;
            touch($dir.'/active');
            $response = response()->json([
                'data' => $user->profileData(),
                ...($mobile ? ['token' => 'v4.'.$id.'.'.$token->plainTextToken, 'token_type' => 'Bearer'] : []),
            ])->header('Cache-Control', 'private, no-store');
            if (! $mobile) {
                $response->headers->setCookie(Cookie::create(self::COOKIE, $id, 0, '/', null, $request->isSecure(), true, false, 'lax'));
            }
            return $response;
        }
        // Refresh inactivity without ever recreating a marker revoked by logout.
        touch($dir);
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');
        if ($request->isMethod('POST') && $request->is('logout', 'api/logout') && $response->getStatusCode() < 400) {
            File::delete($dir.'/active');
            if (! $mobile) {
                return redirect('/login')->withoutCookie(self::COOKIE)->withoutCookie(config('session.cookie'));
            }
        }

        return $response;
    }
}
