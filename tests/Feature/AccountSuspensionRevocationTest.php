<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\AdminRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AccountSuspensionRevocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_old_sessions_remember_cookie_and_api_tokens_cannot_return_after_reactivation(): void
    {
        $user = User::factory()->create();
        $actor = $this->administrator();
        $tokens = [$user->createToken('first', ['mobile'])->plainTextToken, $user->createToken('second', ['mobile'])->plainTextToken];
        $first = $this->webLogin($user, true);
        $second = $this->webLogin($user);
        $sessionName = session()->getName();
        $rememberName = auth()->guard('web')->getRecallerName();
        $remember = $first->getCookie($rememberName, false);
        $this->assertNotNull($remember);
        $this->assertNotEquals($first->getCookie($sessionName, false)->getValue(), $second->getCookie($sessionName, false)->getValue());
        foreach ([$first, $second] as $login) {
            $this->sendRequest('GET', '/profil', cookies: [$sessionName => $login->getCookie($sessionName, false)->getValue()])->assertOk();
        }

        $this->actingAs($actor)->patch(route('admin.users.status', $user), ['account_status' => 'suspended'])->assertRedirect();
        $this->assertSame('suspended', $user->fresh()->account_status);
        $this->assertNull($user->fresh()->remember_token);
        $this->assertCount(0, $user->tokens);
        $this->sendRequest('POST', '/api/login', ['identifier' => $user->email, 'password' => 'password'])->assertForbidden();
        $this->sendRequest('POST', '/login', ['email' => $user->email, 'password' => 'password', 'remember' => true])
            ->assertSessionHasErrors('email')->assertCookieMissing($rememberName);

        $this->actingAs($actor)->patch(route('admin.users.status', $user), ['account_status' => 'active'])->assertRedirect();
        foreach ([$first, $second] as $login) {
            $this->sendRequest('GET', '/profil', cookies: [$sessionName => $login->getCookie($sessionName, false)->getValue()])->assertRedirect(route('login'));
        }
        $this->sendRequest('GET', '/profil', cookies: [$rememberName => $remember->getValue()])->assertRedirect(route('login'));
        foreach ($tokens as $token) {
            $this->sendRequest('GET', '/api/user', bearer: $token)->assertUnauthorized();
        }
        $this->travel(1)->minutes();
        $fresh = $this->sendRequest('POST', '/api/login', ['identifier' => $user->email, 'password' => 'password'])->assertOk();
        $this->sendRequest('GET', '/api/user', bearer: $fresh->json('token'))->assertOk()->assertJsonPath('data.id', $user->id);
        $freshWeb = $this->webLogin($user);
        $this->sendRequest('GET', '/profil', cookies: [$sessionName => $freshWeb->getCookie($sessionName, false)->getValue()])->assertOk();
        $this->assertDatabaseHas('admin_audit_logs', ['actor_user_id' => $actor->id, 'subject_id' => $user->id, 'action' => 'user.status_changed']);
    }

    public function test_audit_veto_preserves_status_generation_remember_token_and_api_tokens(): void
    {
        $user = User::factory()->create();
        $this->webLogin($user, true);
        $remember = $user->fresh()->getRememberToken();
        $token = $user->createToken('before', ['mobile'])->accessToken;
        AdminAuditLog::creating(fn (AdminAuditLog $entry) => $entry->action === 'user.status_changed' ? false : null);

        $this->actingAs($this->administrator())->patchJson(route('admin.users.status', $user), ['account_status' => 'suspended'])
            ->assertInternalServerError();
        $user->refresh();
        $this->assertSame('active', $user->account_status);
        $this->assertSame(0, (int) $user->auth_session_generation);
        $this->assertSame($remember, $user->getRememberToken());
        $this->assertTrue($user->tokens()->whereKey($token->id)->exists());
    }

    public function test_legacy_suspended_account_needs_fresh_credentials_when_reactivated(): void
    {
        $user = User::factory()->create(['account_status' => 'suspended']);
        $user->forceFill(['remember_token' => 'synthetic-legacy'])->save();
        $user->createToken('legacy', ['mobile']);
        $this->actingAs($this->administrator())->patch(route('admin.users.status', $user), ['account_status' => 'active'])->assertRedirect();
        $this->assertSame(1, (int) $user->fresh()->auth_session_generation);
        $this->assertNull($user->fresh()->remember_token);
        $this->assertFalse($user->tokens()->exists());
    }

    private function administrator(): User
    {
        $actor = User::factory()->create();
        $actor->adminRoles()->attach(AdminRole::where('slug', 'super-admin')->sole()->id);

        return $actor;
    }

    private function webLogin(User $user, bool $remember = false): TestResponse
    {
        return $this->sendRequest('POST', '/login', ['email' => $user->email, 'password' => 'password', 'remember' => $remember])->assertRedirect('/');
    }

    private function sendRequest(string $method, string $url, array $input = [], array $cookies = [], ?string $bearer = null): TestResponse
    {
        session()->driver()->flush();
        $this->app['auth']->forgetGuards();
        $this->app['auth']->shouldUse('web');
        $this->app['cookie']->flushQueuedCookies();
        $headers = str_starts_with($url, '/api/') ? ['HTTP_ACCEPT' => 'application/json'] : [];
        if ($bearer !== null) {
            $headers['HTTP_AUTHORIZATION'] = 'Bearer '.$bearer;
        }

        return $this->call($method, $url, $input, $cookies, server: $headers);
    }
}
