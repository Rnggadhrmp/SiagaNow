<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class VisitorTest extends TestCase
{
    public function test_ordinary_login_has_no_exhibition_access(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('Masuk sebagai Pengunjung');
        $this->postJson('/api/visitor/login')->assertNotFound();
        $this->get('/api/visitor/home')->assertNotFound();
    }

    public function test_real_mobile_guards_with_isolated_sqlite_accounts(): void
    {
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $dir = storage_path('app/private/visitor-v4');
        File::ensureDirectoryExists($dir);
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        $pdo = DB::connection()->getPdo();
        $pdo->exec('VACUUM INTO '.$pdo->quote($dir.'/blank.sqlite'));
        config(['siaganow.test_visitors' => true]);
        $this->postJson('/api/visitor/login')->assertForbidden();
        // Simulate the PHP listener's fresh container at each HTTP boundary.
        $reset = function () {
            Auth::forgetGuards();
            DB::purge('visitor');
        };
        $login = function () use ($reset) {
            $reset();
            return $this->postJson('/api/visitor/login', [], ['X-SiagaNow-Mode' => 'android'])
                ->assertOk()->assertJsonPath('data.name', 'Pengunjung SiagaNow')->json('token');
        };
        $send = function ($token, $method, $path, $values = []) use ($reset) {
            $reset();
            return $this->json($method, '/api/'.$path, $values, ['Authorization' => 'Bearer '.$token]);
        };
        $a = $login();
        $b = $login();
        $this->assertTrue($a !== $b);
        $send($a, 'GET', 'user')->assertOk()->assertJsonPath('data.name', 'Pengunjung SiagaNow');
        $send($a, 'GET', 'family-groups')->assertOk()->assertJsonCount(4, 'data.0.participants');
        $send($a, 'PUT', 'family-groups/1/participants/owner/safety', ['request_id' => 'status-a', 'safety_status' => 'unsafe'])->assertOk();
        $send($a, 'GET', 'family-groups')->assertJsonPath('data.0.participants.0.safety_status', 'unsafe');
        $send($b, 'GET', 'family-groups')->assertJsonPath('data.0.participants.0.safety_status', 'safe');
        $send($a, 'POST', 'risk-assessments', ['latitude' => -0.94, 'longitude' => 100.4])->assertCreated();
        $send($a, 'GET', 'risk-assessments')->assertJsonCount(3, 'data');
        $send($b, 'GET', 'risk-assessments')->assertJsonCount(2, 'data');
        $send($b, 'GET', 'reports')->assertJsonCount(3, 'data');
        $send($a, 'GET', 'shelters')->assertJsonPath('data.0.can_navigate', false)->assertJsonPath('data.0.verified_at', null);
        $send($a, 'POST', 'ai/detections')->assertForbidden();
        $send($a, 'POST', 'logout')->assertOk();
        $send($a, 'GET', 'user')->assertUnauthorized();
        $send($login(), 'GET', 'family-groups')->assertJsonPath('data.0.participants.0.safety_status', 'safe');
        $reset();
        $this->assertSame(0, $pdo->query('SELECT count(*) FROM users')->fetchColumn());
    }
}
