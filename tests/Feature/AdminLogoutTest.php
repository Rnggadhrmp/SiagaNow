<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\AdminRole;
use App\Models\User;
use Illuminate\Auth\Events\Logout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class AdminLogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_logout_completes_when_audit_insert_throws(): void
    {
        $this->assertLogoutCompletesAfterAuditFailure(false);
    }

    public function test_logout_completes_when_audit_insert_and_fallback_both_throw(): void
    {
        $this->assertLogoutCompletesAfterAuditFailure(true);
    }

    public function test_normal_logout_preserves_the_audit_actor_remember_cleanup_and_api_token(): void
    {
        $admin = $this->makeAdmin();
        $apiToken = $admin->createToken('synthetic-test')->plainTextToken;
        $login = $this->login($admin, remember: true);
        $rememberName = auth()->guard('web')->getRecallerName();
        $rememberCookie = $login->getCookie($rememberName, false);
        $this->assertNotNull($rememberCookie);
        $rememberToken = $admin->fresh()->getRememberToken();
        $this->assertTrue(is_string($rememberToken) && $rememberToken !== '');
        $session = session()->driver();
        $oldId = $session->getId();
        $oldToken = $session->token();

        $logout = $this->requestWithSession('POST', route('admin.logout'), $login, cookies: [
            $rememberName => $rememberCookie->getValue(),
        ]);

        $this->assertCompletedLogout($logout, $oldId, $oldToken);
        $logout->assertCookieExpired($rememberName);
        $this->assertTrue($admin->fresh()->getRememberToken() !== $rememberToken);
        $this->assertDatabaseCount('admin_audit_logs', 2);
        $this->assertDatabaseHas('admin_audit_logs', [
            'action' => 'admin.logout',
            'actor_user_id' => $admin->id,
            'summary' => 'Admin keluar dari dashboard.',
        ]);
        $this->requestWithSession('GET', route('admin.dashboard'), $login, cookies: [
            $rememberName => $rememberCookie->getValue(),
        ])->assertRedirect(route('admin.login'));
        $this->requestWithSession('GET', route('api.user'), headers: [
            'HTTP_AUTHORIZATION' => 'Bearer '.$apiToken,
            'HTTP_ACCEPT' => 'application/json',
        ])->assertOk()->assertJsonPath('data.id', $admin->id);
    }

    public function test_real_csrf_middleware_requires_the_current_session_token(): void
    {
        $login = $this->login($this->makeAdmin());
        $session = session()->driver();
        $oldId = $session->getId();
        $oldToken = $session->token();
        $this->app->instance('env', 'local'); // Disable only the framework's test-mode CSRF bypass.

        $this->requestWithSession('POST', route('admin.logout'), $login)->assertStatus(419);
        $this->requestWithSession('POST', route('admin.logout'), $login, ['_token' => 'invalid'])->assertStatus(419);
        $this->assertSame(0, AdminAuditLog::where('action', 'admin.logout')->count());
        $this->requestWithSession('GET', route('admin.dashboard'), $login)->assertOk();
        $logout = $this->requestWithSession('POST', route('admin.logout'), $login, ['_token' => $oldToken]);
        $this->assertCompletedLogout($logout, $oldId, $oldToken);
        $this->requestWithSession('POST', route('admin.logout'), $logout, ['_token' => $oldToken])->assertStatus(419);
    }

    public function test_guest_suspended_and_active_non_admin_follow_existing_route_policy(): void
    {
        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'))->assertSessionMissing('success');
        $this->requestWithSession('GET', route('admin.logout'))->assertMethodNotAllowed();
        $admin = $this->makeAdmin();
        $login = $this->login($admin);
        $admin->update(['account_status' => 'suspended']);
        $this->requestWithSession('POST', route('admin.logout'), $login)->assertForbidden()->assertSessionMissing('success');
        $this->assertSame(0, AdminAuditLog::where('action', 'admin.logout')->count());

        $user = User::factory()->create();
        $login = $this->requestWithSession('POST', route('login.store'), input: [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect();
        $this->requestWithSession('GET', route('admin.dashboard'), $login)->assertForbidden();
        $this->requestWithSession('POST', route('admin.logout'), $login)->assertRedirect(route('admin.login'));
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'admin.logout', 'actor_user_id' => $user->id]);
    }

    public function test_guard_error_does_not_return_success_or_write_a_logout_audit(): void
    {
        $login = $this->login($this->makeAdmin());
        Exceptions::fake();
        Event::listen(Logout::class, static function (): void {
            throw new RuntimeException('Synthetic guard failure');
        });

        $this->requestWithSession('POST', route('admin.logout'), $login)->assertInternalServerError()->assertSessionMissing('success');
        $this->assertSame(0, AdminAuditLog::where('action', 'admin.logout')->count());
    }

    public function test_session_destroy_error_does_not_return_success_or_write_a_logout_audit(): void
    {
        $login = $this->login($this->makeAdmin());
        Exceptions::fake();
        $session = session()->driver();
        $handler = Mockery::mock($session->getHandler());
        $handler->shouldReceive('destroy')->once()->andThrow(new RuntimeException('Synthetic session destroy failure'));
        $session->setHandler($handler);

        $this->requestWithSession('POST', route('admin.logout'), $login)->assertInternalServerError()->assertSessionMissing('success');
        $this->assertSame(0, AdminAuditLog::where('action', 'admin.logout')->count());
    }

    private function assertLogoutCompletesAfterAuditFailure(bool $fallbackFails): void
    {
        $login = $this->login($this->makeAdmin());
        $session = session()->driver();
        $oldId = $session->getId();
        $oldToken = $session->token();
        $this->requestWithSession('GET', route('admin.dashboard'), $login)->assertOk();
        DB::unprepared(<<<'SQL'
            CREATE TEMP TRIGGER fail_admin_logout_audit
            BEFORE INSERT ON admin_audit_logs WHEN NEW.action = 'admin.logout'
            BEGIN SELECT RAISE(ABORT, 'Synthetic audit insert failure'); END
            SQL);
        Exceptions::fake();
        $diagnostics = [];
        Log::shouldReceive('warning')->andReturnUsing(function (...$arguments) use (&$diagnostics, $fallbackFails): void {
            $diagnostics[] = $arguments;
            if ($fallbackFails) {
                throw new RuntimeException('Synthetic fallback failure');
            }
        });

        try {
            $logout = $this->requestWithSession('POST', route('admin.logout'), $login);
            $idRotated = $session->getId() !== $oldId;
            $tokenRotated = $session->token() !== $oldToken;
            $oldSessionRemoved = $session->getHandler()->read($oldId) === '';
            $successFlashed = $session->get('success') === 'Anda telah keluar dari dashboard.';
            $staleRequest = $this->requestWithSession('GET', route('admin.dashboard'), $login);

            $this->assertSame([
                'logout_status' => 302,
                'old_cookie_dashboard_status' => 302,
                'session_id_rotated' => true,
                'csrf_token_rotated' => true,
                'old_session_removed' => true,
                'logout_audit_rows' => 0,
            ], [
                'logout_status' => $logout->getStatusCode(),
                'old_cookie_dashboard_status' => $staleRequest->getStatusCode(),
                'session_id_rotated' => $idRotated,
                'csrf_token_rotated' => $tokenRotated,
                'old_session_removed' => $oldSessionRemoved,
                'logout_audit_rows' => AdminAuditLog::where('action', 'admin.logout')->count(),
            ]);
            $logout->assertRedirect(route('admin.login'));
            $this->assertTrue($successFlashed);
            $staleRequest->assertRedirect(route('admin.login'));
            $this->assertGuest('web');
            $this->assertSame([['Admin logout audit persistence failed.']], $diagnostics);
            $this->assertDatabaseCount('admin_audit_logs', 1);
            $this->requestWithSession('GET', route('admin.dashboard'), $logout)->assertRedirect(route('admin.login'));
        } finally {
            DB::unprepared('DROP TRIGGER IF EXISTS fail_admin_logout_audit');
        }
    }

    private function assertCompletedLogout(TestResponse $logout, string $oldId, string $oldToken): void
    {
        $logout->assertRedirect(route('admin.login'))->assertSessionHas('success', 'Anda telah keluar dari dashboard.');
        $session = session()->driver();
        $this->assertTrue($session->getId() !== $oldId);
        $this->assertTrue(is_string($session->token()) && $session->token() !== $oldToken);
        $this->assertTrue($session->getHandler()->read($oldId) === '');
        $this->assertGuest('web');
    }

    private function makeAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->adminRoles()->attach(AdminRole::where('slug', 'super-admin')->sole()->id);

        return $admin;
    }

    private function login(User $admin, bool $remember = false): TestResponse
    {
        return $this->post(route('admin.login.store'), [
            'email' => $admin->email,
            'password' => 'password',
            'remember' => $remember,
        ])->assertRedirect(route('admin.dashboard'));
    }

    private function requestWithSession(string $method, string $url, ?TestResponse $previous = null, array $input = [], array $cookies = [], array $headers = []): TestResponse
    {
        $session = session()->driver();
        if ($previous !== null) {
            $cookie = $previous->getCookie($session->getName(), false);
            $this->assertNotNull($cookie);
            $cookies[$session->getName()] = $cookie->getValue();
        }
        $session->flush();
        $this->app['auth']->forgetGuards();
        $this->app['cookie']->flushQueuedCookies();

        return $this->call($method, $url, $input, $cookies, server: $headers);
    }
}
