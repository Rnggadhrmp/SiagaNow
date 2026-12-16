<?php

namespace Tests\Feature;

use App\Models\FamilyGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class FamilyParticipantTest extends TestCase
{
    use RefreshDatabase;

    private function loginAsMember(User $account): void
    {
        Auth::forgetGuards();
        $this->withToken($account->createToken('mobile', ['mobile'])->plainTextToken);
    }

    public function test_status_and_consent_follow_authenticated_membership_only(): void
    {
        $this->freezeSecond();
        $owner = User::factory()->create(['name' => 'Rian Pratama']);
        $sister = User::factory()->create(['phone' => '080000000001', 'name' => 'Nadia']);
        $outsider = User::factory()->create();
        $group = FamilyGroup::create(['name' => 'Keluarga Pratama', 'user_id' => $owner->id]);
        $member = $group->members()->create(['name' => 'Nama lama', 'relation' => 'Kakak']);
        $root = "/api/family-groups/$group->id";
        $me = "$root/participants/owner";
        $peer = "$root/participants/$member->id";
        $this->loginAsMember($owner);
        $code = $this->postJson("$root/members/$member->id/invitation")->assertCreated()->json('data.code');
        $this->postJson('/api/family-invitations/accept', ['code' => $code])->assertConflict();
        $this->loginAsMember($sister);
        $this->postJson('/api/family-invitations/accept', ['code' => $code])->assertOk()
            ->assertJsonPath('data.participants.1.name', 'Nadia')->assertJsonPath('data.participants.1.is_self', true)
            ->assertJsonPath('data.participants.1.share_phone', false);
        $this->loginAsMember($owner);
        $this->getJson("$peer/contact")->assertExactJson(['data' => ['phone' => null]]);
        $this->putJson("$peer/sharing", ['share_phone' => true])->assertNotFound();
        $input = ['safety_status' => 'safe', 'request_id' => 'first'];
        $this->putJson("$peer/safety", $input)->assertNotFound();
        $first = $this->putJson("$me/safety", $input)->assertOk()->assertJsonPath('data.safety_status', 'safe');
        $this->travel(1)->minute();
        $this->putJson("$me/safety", $input)->assertJsonPath('data.confirmed_at', $first->json('data.confirmed_at'));
        $this->putJson("$me/safety", ['safety_status' => 'bad', 'request_id' => 'x', 'message' => str_repeat('x', 251)])
            ->assertUnprocessable()->assertJsonValidationErrors(['safety_status', 'message']);
        $this->getJson('/api/family-groups')->assertJsonPath('data.0.participants.0.safety_status', 'safe');
        $latest = $this->putJson("$me/safety", [
            'request_id' => 'second', 'safety_status' => 'unsafe', 'message' => 'Perlu bantuan.',
        ])->assertOk()->json('data.confirmed_at');
        $this->assertNotSame($first->json('data.confirmed_at'), $latest);
        $this->loginAsMember($sister);
        $this->getJson('/api/family-memberships')->assertOk()
            ->assertJsonPath('data.0.participants.0.safety_status', 'unsafe')
            ->assertJsonPath('data.0.participants.0.message', 'Perlu bantuan.')
            ->assertJsonPath('data.0.participants.0.confirmed_at', $latest)
            ->assertJsonMissingPath('data.0.participants.0.share_phone');
        $this->putJson("$me/safety", $input)->assertNotFound();
        $member->forceFill(['reminder_enabled' => true, 'reminder_frequency_hours' => 24])->save();
        $this->putJson("$peer/safety", $input)->assertOk();
        $this->assertNotNull($member->refresh()->next_reminder_at);
        $this->putJson("$peer/sharing", ['share_phone' => true])->assertOk();
        $this->loginAsMember($outsider);
        $this->getJson("$peer/contact")->assertNotFound();
        $this->putJson("$peer/safety", $input)->assertNotFound();
        $this->loginAsMember($owner);
        $this->getJson("$peer/contact")->assertExactJson(['data' => ['phone' => '080000000001']])
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->getJson('/api/family-groups')->assertDontSee('080000000001');
        $sister->update(['phone' => '080000000002']);
        $this->getJson("$peer/contact")->assertJsonPath('data.phone', '080000000002');
        $this->loginAsMember($sister);
        $this->putJson("$peer/sharing", ['share_phone' => false])->assertOk();
        $this->loginAsMember($owner);
        $this->getJson("$peer/contact")->assertJsonPath('data.phone', null);
        $this->travel(25)->hours();
        $this->getJson('/api/family-groups')->assertJsonPath('data.0.participants.0.safety_status', 'unknown')
            ->assertJsonPath('data.0.participants.1.safety_status', 'unknown');
        $this->putJson("$me/sharing", ['share_phone' => true])->assertOk();
        $this->deleteJson("$root/members/$member->id")->assertOk();
        $this->assertDatabaseMissing('family_reports', ['user_id' => $sister->id]);
        $this->loginAsMember($sister);
        $this->getJson("$me/contact")->assertNotFound();
        $this->putJson("$peer/safety", $input)->assertNotFound();
    }
}
