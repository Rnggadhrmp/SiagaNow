<?php

namespace Tests\Feature;

use App\Models\AdminRole;
use App\Models\FamilyGroup;
use App\Models\Shelter;
use App\Models\User;
use App\Services\VerificationRevision;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductCompletionTest extends TestCase
{
    use RefreshDatabase;

    private function login(User $user): void
    {
        Auth::forgetGuards();
        $this->withToken($user->createToken('mobile', ['mobile'])->plainTextToken);
    }

    public function test_profile_changes_persist_and_only_the_current_account_can_read_or_change_its_photo(): void
    {
        Storage::fake('local');
        $a = User::factory()->create();
        $b = User::factory()->create(['phone' => '081234567890']);
        $this->getJson('/api/profile/avatar')->assertUnauthorized();
        $this->postJson('/api/profile', ['name' => 'A'])->assertUnauthorized();
        $this->login($a);
        $this->getJson('/api/user')->assertJsonPath('data.profile_editable', true)->assertJsonPath('data.avatar_version', null);
        $this->postJson('/api/profile', ['phone' => $b->phone])->assertUnprocessable();
        $this->postJson('/api/profile', ['phone' => '123'])->assertUnprocessable();
        $this->postJson('/api/profile', ['user_id' => $b->id, 'name' => 'A'])->assertUnprocessable();
        $this->postJson('/api/profile', ['avatar' => UploadedFile::fake()->createWithContent('photo.jpg', 'not an image')])
            ->assertUnprocessable();
        $this->postJson('/api/profile', ['avatar' => UploadedFile::fake()->image('a.jpg', 4097, 2)])->assertUnprocessable();
        $this->postJson('/api/profile', ['avatar' => UploadedFile::fake()->image('a.jpg')->size(2049)])->assertUnprocessable();
        $version = $this->postJson('/api/profile', [
            'name' => 'Nama Tengah Akhir', 'phone' => '+6281234567890', 'avatar' => UploadedFile::fake()->image('foto.png'),
        ])->assertOk()->assertJsonMissingPath('data.avatar_path')->json('data.avatar_version');
        $this->assertNotEmpty($version);
        $original = $a->refresh()->avatar_path;
        $this->assertSame('NA', $a->initials());
        $this->assertArrayNotHasKey('avatar_path', $a->toArray());
        $this->login($b);
        $this->getJson("/api/profile/avatar?v=$version")->assertNotFound();
        $this->getJson("/api/profile/avatar?user_id=$a->id")->assertNotFound();
        $this->assertSame($b->name, $b->fresh()->name);
        $this->login($a);
        $this->getJson('/api/user')->assertJsonPath('data.avatar_version', $version)
            ->assertJsonPath('data.name', 'Nama Tengah Akhir')->assertJsonPath('data.phone', '+6281234567890');
        $photo = $this->get("/api/profile/avatar?v=$version")->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->assertStringContainsString('no-store', $photo->headers->get('Cache-Control'));
        $this->assertSame('image/jpeg', getimagesizefromstring($photo->streamedContent())['mime']);
        $this->postJson('/api/profile', ['avatar' => UploadedFile::fake()->image('other.jpg')])->assertOk();
        Storage::disk('local')->assertMissing($original);
        $this->getJson("/api/profile/avatar?v=$version")->assertNotFound();
        $replacement = $a->refresh()->avatar_path;
        $this->postJson('/api/profile', ['remove_avatar' => true])->assertOk()->assertJsonPath('data.avatar_version', null);
        Storage::disk('local')->assertMissing($replacement);
        $this->getJson('/api/profile/avatar')->assertNotFound();
    }

    private function family(): array
    {
        $owner = User::factory()->create(['phone' => '08100000001']);
        $participant = User::factory()->create(['phone' => '08100000002']);
        $group = FamilyGroup::create(['name' => 'Keluarga A', 'user_id' => $owner->id]);
        $member = $group->members()->make(['name' => 'Anggota A']);
        $member->user_id = $participant->id;
        $member->save();

        return [$owner, $participant, $group, $member];
    }

    public function test_web_profile_and_mobile_share_private_media_and_account_fields(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['phone' => null]);
        $this->actingAs($user->refresh())->from('/profil')->post('/profil', [
            'name' => 'Nama Web', 'phone' => '', 'avatar' => null,
        ])->assertRedirect('/profil')->assertSessionHas('success');
        $this->post('/profil', [
            'name' => 'Nama Web', 'phone' => '081234567890', 'avatar' => UploadedFile::fake()->image('profil.png'),
        ])->assertRedirect('/profil')->assertSessionHas('success');
        $this->login($user);
        $version = $this->getJson('/api/user')->assertOk()->assertJsonPath('data.name', 'Nama Web')
            ->assertJsonPath('data.phone', '081234567890')->json('data.avatar_version');
        $this->assertNotEmpty($version);
        $this->get("/api/profile/avatar?v=$version")->assertOk();
        $this->postJson('/api/profile', ['name' => 'Nama Seluler', 'avatar' => UploadedFile::fake()->image('foto.jpg')])
            ->assertOk();
        Auth::forgetGuards();
        $this->actingAs($user->refresh());
        $this->get("/profil/avatar?v=$version")->assertNotFound();
        $this->get('/profil/avatar?v='.$user->avatarVersion())->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->assertSame('Nama Seluler', $user->name);
        $this->post('/profil', ['remove_avatar' => '1'])->assertSessionHas('success');
        $this->login($user);
        $this->getJson('/api/profile/avatar')->assertNotFound();
    }

    public function test_meeting_point_is_owner_managed_and_revalidated_whenever_a_shelter_changes(): void
    {
        [$owner, $participant, $group] = $this->family();
        $path = "/api/family-groups/$group->id/meeting-point";
        $manual = ['name' => 'Gerbang A', 'latitude' => 1.5, 'longitude' => 2.3];
        $this->putJson($path, $manual)->assertUnauthorized();
        $this->login($participant);
        $this->putJson($path, $manual)->assertNotFound();
        $this->login($owner);
        $this->putJson($path, [...$manual, 'latitude' => 91])->assertUnprocessable();
        $this->putJson($path, [...$manual, 'shelter_id' => 1])->assertUnprocessable();
        $this->putJson($path, $manual)->assertOk()->assertJsonPath('data.latitude', 1.5);
        $this->login($participant);
        $this->getJson('/api/family-memberships')->assertJsonPath('data.0.group.meeting_point.name', 'Gerbang A');
        $this->login($owner);
        $shelter = Shelter::create([...$this->place(), 'verified_at' => now()]);
        $this->putJson($path, ['shelter_id' => $shelter->id])->assertOk()->assertJsonPath('data.name', $shelter->name);
        $shelter->update(['name' => 'Gedung B']);
        $this->getJson('/api/family-groups')->assertJsonPath('data.0.meeting_point.name', 'Gedung B');
        foreach ([['status' => 'closed'], ['status' => 'open', 'occupied' => 5],
            ['occupied' => 1, 'source' => 'Data simulasi'], ['source' => 'Sumber A', 'verified_at' => null]] as $changes) {
            $shelter->update($changes);
            $this->putJson($path, ['shelter_id' => $shelter->id])->assertUnprocessable();
            $this->getJson('/api/family-groups')->assertJsonPath('data.0.meeting_point', null);
        }
    }

    public function test_transfer_preserves_identity_and_consent_refuses_stale_ownership_and_leave_revokes_every_access(): void
    {
        [$owner, $participant, $group, $member] = $this->family();
        $path = "/api/family-groups/$group->id";
        $transfer = ['confirm' => true, 'member_id' => $member->id];
        $this->login($participant);
        $this->postJson("$path/transfer", $transfer)->assertNotFound();
        $this->putJson("$path/participants/$member->id/safety", [
            'safety_status' => 'unsafe', 'message' => 'Pesan', 'request_id' => 'update',
        ])->assertOk();
        $this->login($owner);
        $this->postJson("$path/leave", ['confirm' => true])->assertConflict();
        $this->postJson("$path/transfer", ['member_id' => $member->id])->assertUnprocessable();
        $this->postJson("$path/transfer", [...$transfer, 'member_id' => 987654])->assertNotFound();
        $this->putJson("$path/participants/owner/sharing", ['share_phone' => true])->assertOk();
        $unlinked = $group->members()->create(['name' => 'Undangan']);
        $invite = $this->postJson("$path/members/$unlinked->id/invitation")->assertCreated()->json('data.code');
        $this->postJson("$path/transfer", [...$transfer, 'member_id' => $unlinked->id])->assertConflict();
        $this->postJson("$path/transfer", $transfer)->assertOk();
        $former = $group->members()->where('user_id', $owner->id)->sole();
        $this->assertNotSame($member->id, $former->id);
        $this->assertNull($unlinked->fresh()->invite_code_hash);
        $this->assertNotEmpty($invite);
        Route::bind('familyGroup', static fn () => clone $group);
        $this->putJson($path, ['name' => 'Permintaan lama'])->assertNotFound();
        $this->deleteJson($path)->assertNotFound();
        $this->postJson("$path/transfer", $transfer)->assertNotFound();
        $this->getJson("$path/participants/owner/contact")->assertJsonPath('data.phone', null);
        $this->login($participant);
        $this->getJson('/api/family-groups')->assertJsonPath('data.0.participants.0.safety_status', 'unsafe');
        $this->getJson("$path/participants/$former->id/contact")->assertJsonPath('data.phone', $owner->phone);
        $this->login($owner);
        $this->postJson("$path/leave", ['confirm' => false])->assertUnprocessable();
        $this->postJson("$path/leave", ['confirm' => true])->assertOk();
        $this->getJson('/api/family-memberships')->assertJsonCount(0, 'data');
        $this->getJson("$path/participants/owner/contact")->assertNotFound();
        $this->getJson("$path/check-ins")->assertNotFound();
        $this->postJson("$path/leave", ['confirm' => true])->assertNotFound();
        $this->assertDatabaseMissing('family_reports', ['family_group_id' => $group->id, 'user_id' => $owner->id]);
        $this->assertDatabaseMissing('family_members', ['id' => $former->id]);
    }

    public function test_ineligible_successor_does_not_change_either_family(): void
    {
        [$owner, $participant, $group, $member] = $this->family();
        $this->login($owner);
        $path = "/api/family-groups/$group->id/transfer";
        $payload = ['confirm' => true, 'member_id' => $member->id];
        $participant->update(['account_status' => 'suspended']);
        $this->postJson($path, $payload)->assertConflict();
        $participant->update(['account_status' => 'active']);
        FamilyGroup::create(['name' => 'Grup B', 'user_id' => $participant->id]);
        $this->postJson($path, $payload)->assertConflict();
        $this->assertSame($owner->id, $group->fresh()->user_id);
        $this->assertSame($participant->id, $member->fresh()->user_id);
    }

    private function place(): array
    {
        return [
            'name' => 'Gedung A', 'address' => 'Jalan A', 'latitude' => 1.5, 'longitude' => 2.5,
            'capacity' => 5, 'status' => 'open', 'source' => 'Sumber A', 'source_url' => 'https://example.test/a',
        ];
    }

    public function test_shelter_admin_validates_and_requires_review_for_each_change(): void
    {
        $user = User::factory()->create();
        $user->adminRoles()->attach(AdminRole::where('slug', 'disaster-officer')->value('id'));
        $this->actingAs($user);
        $path = '/admin/shelters';
        foreach ([['occupied' => -1], ['occupied' => 6], ['occupied' => 1, 'capacity' => null],
            ['facilities' => ['invalid']], ['facilities' => ['Toilet', 'Toilet']]] as $invalid) {
            $this->postJson($path, [...$this->place(), ...$invalid])->assertUnprocessable();
        }
        $this->postJson($path, [...$this->place(), 'occupied' => 0, 'facilities' => ['Toilet']])->assertRedirect();
        $place = Shelter::sole();
        $verify = fn () => $this->patchJson("$path/$place->id/verification", [
            'verified' => true, 'revision' => app(VerificationRevision::class)->fingerprint($place->fresh()),
        ]);
        $verify()->assertRedirect();
        $this->getJson('/api/shelters')->assertJsonPath('data.0.occupied', 0)->assertJsonPath('data.0.remaining', 5)
            ->assertJsonPath('data.0.facilities.0', 'Toilet')->assertJsonPath('data.0.can_navigate', true)
            ->assertJsonMissingPath('data.0.verified_by')->assertJsonStructure(['data' => [['updated_at', 'verified_at', 'source']]]);
        $this->putJson("$path/$place->id", [...$this->place(), 'occupied' => 5, 'facilities_present' => 1])->assertRedirect();
        $this->assertNull($place->fresh()->verified_at);
        $this->putJson("$path/$place->id", [...$this->place(), 'capacity' => 4])->assertUnprocessable();
        $verify()->assertRedirect();
        $this->getJson('/api/shelters')->assertJsonPath('data.0.remaining', 0)->assertJsonPath('data.0.can_navigate', false)
            ->assertJsonPath('data.0.facilities', []);
        $this->putJson("$path/$place->id", [...$this->place(), 'occupied' => null, 'status' => 'closed'])->assertRedirect();
        $verify()->assertRedirect();
        $this->getJson('/api/shelters')->assertJsonPath('data.0.occupied', null)
            ->assertJsonPath('data.0.remaining', null)->assertJsonPath('data.0.can_navigate', false);
        $this->putJson("$path/$place->id", [...$this->place(), 'name' => 'Shelter sintetis'])->assertRedirect();
        $verify()->assertUnprocessable();
        $place->update(['verified_at' => now()]);
        $this->getJson('/api/shelters')->assertJsonPath('data.0.is_simulation', true)
            ->assertJsonPath('data.0.verified_at', null)->assertJsonPath('data.0.can_navigate', false);
    }

    public function test_rollback_and_reapply_preserve_existing_rows_and_guard_legacy_responses(): void
    {
        [$owner, , $group] = $this->family();
        $shelter = Shelter::create([...$this->place(), 'verified_at' => now()]);
        $migration = require database_path('migrations/2026_12_18_000001_add_product_fields.php');
        $migration->down();
        $this->login($owner);
        $this->getJson('/api/user')->assertJsonPath('data.profile_editable', false);
        $this->getJson('/api/family-groups')->assertJsonPath('data.0.family_management_available', false);
        $this->putJson("/api/family-groups/$group->id/meeting-point", ['shelter_id' => $shelter->id])->assertStatus(503);
        $this->getJson('/api/shelters')->assertOk()->assertJsonPath('data.0.occupied', null);
        $migration->up();
        $this->assertTrue($owner->fresh()->profileEditable());
        $this->assertTrue($group->fresh()->managementAvailable());
        $this->assertTrue(Shelter::managementAvailable());
        $this->assertNull($shelter->fresh()->remaining);
    }
}
