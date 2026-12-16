<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ApiSecurityMatrixTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_registered_admin_permission_denies_unprivileged_users(): void
    {
        $user = User::factory()->create();
        $checked = [];
        foreach (Route::getRoutes() as $route) {
            foreach ($route->middleware() as $middleware) {
                if (!str_starts_with($middleware, 'admin.permission:')) continue;
                $permission = substr($middleware, strlen('admin.permission:'));
                $request = \Illuminate\Http\Request::create('/'.$route->uri());
                $request->setUserResolver(fn () => $user);
                try {
                    app(\App\Http\Middleware\EnsureAdminPermission::class)->handle($request, fn () => response('unexpected'), $permission);
                    $this->fail('Permission was not enforced: '.$permission);
                } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
                    $this->assertSame(403, $exception->getStatusCode());
                }
                $checked[] = $permission;
            }
        }
        $this->assertGreaterThan(8, count(array_unique($checked)));
    }

    public function test_repeated_notification_read_creates_one_marker_for_each_user(): void
    {
        $event = \App\Models\FloodAlertEvent::create([
            'id' => (string) \Illuminate\Support\Str::uuid(), 'source' => 'admin_manual_simulation',
            'previous_status' => 'unknown', 'status' => 'warning', 'location' => 'Test',
            'observed_at' => now(), 'delivery_status' => 'not_required',
        ]);
        foreach ([User::factory()->create(), User::factory()->create()] as $user) {
            $token = $user->createToken('mobile', ['mobile'])->plainTextToken;
            for ($attempt = 0; $attempt < 2; $attempt++) {
                Auth::forgetGuards();
                $this->withToken($token)->postJson('/api/flood-notifications/'.$event->id.'/read')
                    ->assertOk()->assertJsonPath('is_read', true);
            }
            $this->assertSame(1, $event->reads()->where('user_id', $user->id)->count());
        }
        $this->assertSame(2, $event->reads()->count());
    }

    public function test_competing_invitation_claim_cannot_overwrite_the_winner(): void
    {
        $owner = User::factory()->create();
        $winner = User::factory()->create();
        $loser = User::factory()->create();
        $group = \App\Models\FamilyGroup::create(['user_id' => $owner->id, 'name' => 'Test']);
        $member = $group->members()->create(['name' => 'Member']);
        $member->forceFill(['invite_code_hash' => hash('sha256', 'test-code'), 'invite_expires_at' => now()->addHour()])->save();
        // Deterministic interleaving: another claimant wins after the first SELECT,
        // before this request attempts its conditional UPDATE.
        \App\Models\FamilyMember::retrieved(function ($loaded) use ($member, $winner) {
            if ($loaded->id === $member->id && $loaded->invite_code_hash !== null) {
                \Illuminate\Support\Facades\DB::table('family_members')->where('id', $member->id)
                    ->update(['user_id' => $winner->id, 'invite_code_hash' => null, 'invite_expires_at' => null]);
            }
        });
        try {
            $this->withToken($loser->createToken('mobile', ['mobile'])->plainTextToken)
                ->postJson('/api/family-invitations/accept', ['code' => 'test-code'])->assertConflict();
            $this->assertDatabaseHas('family_members', ['id' => $member->id, 'user_id' => $winner->id]);
        } finally {
            \App\Models\FamilyMember::flushEventListeners();
        }
    }

    public function test_expired_invitation_cannot_be_accepted_or_link_an_account(): void
    {
        $owner = User::factory()->create();
        $claimant = User::factory()->create();
        $group = \App\Models\FamilyGroup::create(['user_id' => $owner->id, 'name' => 'Expired invitation']);
        $member = $group->members()->create(['name' => 'Expired member']);
        $member->forceFill([
            'invite_code_hash' => hash('sha256', 'expired-code'),
            'invite_expires_at' => now()->subMinute(),
        ])->save();
        $token = $claimant->createToken('mobile', ['mobile'])->plainTextToken;

        $this->withToken($token)->postJson('/api/family-invitations/accept', ['code' => 'expired-code'])
            ->assertUnprocessable();

        $this->assertDatabaseHas('family_members', [
            'id' => $member->id,
            'user_id' => null,
            'invite_code_hash' => hash('sha256', 'expired-code'),
        ]);
    }

    public function test_unrelated_and_linked_members_cannot_manage_another_owners_group(): void
    {
        $owner = User::factory()->create();
        $linked = User::factory()->create();
        $outsider = User::factory()->create();
        $group = \App\Models\FamilyGroup::create(['user_id' => $owner->id, 'name' => 'Test']);
        $member = $group->members()->create(['name' => 'Member']);
        $member->forceFill(['user_id' => $linked->id])->save();
        foreach ([$linked, $outsider] as $user) {
            $token = $user->createToken('mobile', ['mobile'])->plainTextToken;
            foreach ([['GET', "family-groups/$group->id"], ['PUT', "family-groups/$group->id"], ['DELETE', "family-groups/$group->id"], ['POST', "family-groups/$group->id/members"], ['PUT', "family-groups/$group->id/members/$member->id"], ['DELETE', "family-groups/$group->id/members/$member->id"], ['POST', "family-groups/$group->id/members/$member->id/invitation"]] as [$method, $path]) {
                Auth::forgetGuards();
                $this->withToken($token)->json($method, '/api/'.$path, ['name' => 'Unauthorized'])->assertNotFound();
            }
        }
    }

    public function test_invalid_notification_identifiers_are_concealed(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile', ['mobile'])->plainTextToken;
        foreach (['not-a-uuid', '00000000-0000-0000-0000-000000000000'] as $id) {
            $this->withToken($token)->postJson('/api/flood-notifications/'.$id.'/read')->assertNotFound();
        }
    }

    public function test_every_protected_api_route_rejects_guests_and_invalid_tokens(): void
    {
        $count = 0;
        foreach (Route::getRoutes() as $route) {
            if (!str_starts_with($route->uri(), 'api/') || !in_array('auth:sanctum', $route->middleware(), true)) continue;
            $uri = '/'.preg_replace('/\{[^}]+\}/', '999999', $route->uri());
            $method = $route->methods()[0];
            Auth::forgetGuards();
            $this->json($method, $uri)->assertUnauthorized();
            Auth::forgetGuards();
            $this->withToken('invalid-token')->json($method, $uri)->assertUnauthorized();
            $this->flushHeaders();
            $count++;
        }
        $this->assertGreaterThan(20, $count);
    }

    public function test_every_protected_api_route_rejects_expired_revoked_and_wrong_ability_tokens(): void
    {
        $user = User::factory()->create();
        $expired = $user->createToken('expired', ['mobile'], now()->subMinute())->plainTextToken;
        $revoked = $user->createToken('revoked', ['mobile']);
        $revokedValue = $revoked->plainTextToken;
        $revoked->accessToken->delete();
        $wrong = $user->createToken('wrong', ['other'])->plainTextToken;
        foreach (Route::getRoutes() as $route) {
            if (!str_starts_with($route->uri(), 'api/') || !in_array('auth:sanctum', $route->middleware(), true)) continue;
            $uri = '/'.preg_replace('/\{[^}]+\}/', '999999', $route->uri());
            foreach ([$expired, $revokedValue] as $token) {
                Auth::forgetGuards();
                $this->withToken($token)->json($route->methods()[0], $uri)->assertUnauthorized();
            }
            // Bound missing resources may be concealed before ability middleware.
            Auth::forgetGuards();
            $response = $this->withToken($wrong)->json($route->methods()[0], $uri);
            $this->assertContains($response->status(), [403, 404]);
        }
    }

    public function test_inactive_account_cannot_access_existing_private_collections(): void
    {
        $user = User::factory()->create(['account_status' => 'inactive']);
        $token = $user->createToken('mobile', ['mobile'])->plainTextToken;
        foreach (['user', 'reports', 'risk-assessments', 'family-groups', 'family-memberships', 'flood-notifications'] as $path) {
            Auth::forgetGuards();
            $this->withToken($token)->getJson('/api/'.$path)->assertForbidden();
        }
    }
}
