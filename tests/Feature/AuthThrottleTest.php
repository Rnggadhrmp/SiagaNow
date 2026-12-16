<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthThrottleTest extends TestCase
{
    use RefreshDatabase;

    private const MESSAGE = 'Terlalu banyak percobaan. Silakan coba lagi setelah waktu tunggu berakhir.';

    public function test_web_login_and_registration_are_limited_separately_by_ip(): void
    {
        $this->freezeTime();
        foreach (['/login', '/register'] as $path) {
            for ($attempt = 0; $attempt < 6; $attempt++) {
                $this->postJson($path, ['email' => "synthetic-{$attempt}@example.test"])->assertUnprocessable();
            }
            $this->postJson($path, [
                'name' => 'Synthetic Person', 'email' => 'blocked@example.test', 'phone' => '01001', 'address' => 'Synthetic address',
                'password' => 'fixture-password', 'password_confirmation' => 'fixture-password',
            ])->assertTooManyRequests()->assertHeader('Retry-After', '60')->assertExactJson(['message' => self::MESSAGE]);
        }
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertGuest();
    }

    public function test_login_pair_normalizes_email_and_is_shared_across_channels_without_global_account_lockout(): void
    {
        $this->freezeTime();
        $user = User::factory()->create(['email' => 'member@example.test', 'password' => Hash::make('fixture-password')]);
        for ($i = 0; $i < 5; $i++) {
            $endpoint = ['/login', '/admin/login', '/api/login'][$i % 3];
            $field = $endpoint === '/api/login' ? 'identifier' : 'email';
            $this->postJson($endpoint, [$field => $i % 2 ? ' MEMBER@example.test ' : $user->email, 'password' => 'wrong']);
        }

        $this->travel(17)->seconds();
        $this->postJson('/api/login', ['identifier' => $user->email, 'password' => 'fixture-password'])
            ->assertTooManyRequests()->assertHeader('Retry-After', '43')->assertExactJson(['message' => self::MESSAGE]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertGuest();

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.11'])->postJson('/api/login', [
            'identifier' => $user->email, 'password' => 'fixture-password',
        ])->assertOk()->assertJsonStructure(['token', 'token_type', 'expires_at']);
        $this->travel(43)->seconds();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->post('/login', [
            'email' => $user->email, 'password' => 'fixture-password',
        ])->assertRedirect();
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_ip_budget_covers_malformed_ids_and_untrusted_forwarded_headers(): void
    {
        $this->freezeTime();
        foreach ([null, [], str_repeat('a', 300), 'invalid-email', 'a@example.test', 'b@example.test'] as $i => $id) {
            $this->postJson('/api/login', ['identifier' => $id], ['X-Forwarded-For' => '192.0.2.'.($i + 1)])
                ->assertUnprocessable();
        }

        $this->post('/admin/login', [], ['X-Forwarded-For' => '192.0.2.99'])
            ->assertTooManyRequests()->assertHeader('Retry-After', '60')->assertSee(self::MESSAGE);
        $this->assertGuest();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_registration_pair_budget_is_shared_and_does_not_issue_tokens_when_blocked(): void
    {
        $this->freezeTime();
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson($attempt % 2 ? '/register' : '/api/register', ['email' => ' NEW@example.test '])
                ->assertUnprocessable();
        }
        $this->postJson('/api/register', [
            'name' => 'Synthetic Person', 'email' => 'new@example.test', 'phone' => '01002',
            'password' => 'fixture-password', 'password_confirmation' => 'fixture-password',
        ])->assertTooManyRequests()->assertExactJson(['message' => self::MESSAGE]);
        $this->postJson('/api/login', ['identifier' => 'new@example.test', 'password' => 'fixture-password'])
            ->assertUnprocessable();
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
