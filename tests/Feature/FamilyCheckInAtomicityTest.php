<?php

namespace Tests\Feature;

use App\Models\FamilyGroup;
use App\Models\FamilyMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FamilyCheckInAtomicityTest extends TestCase
{
    use RefreshDatabase;

    public function test_route_snapshot_from_before_the_winner_cannot_apply_same_check_in_twice(): void
    {
        [$member] = $this->member();
        $stale = clone $member;
        $this->clock('2026-01-01 00:00:00');
        $first = $this->check($member, 'event-a')->assertOk()->assertJsonPath('data.duplicate', false);
        $this->record('race_winner', $first, $member);
        $original = $this->stored($member);

        Route::bind('member', static fn () => clone $stale);
        $this->clock('2026-01-02 03:00:00');
        $loser = $this->check($member, 'event-a')->assertOk();
        $this->record('stale_identical', $loser, $member);

        $loser->assertJsonPath('data.duplicate', true)
            ->assertJsonPath('data.check_in_at', $first->json('data.check_in_at'))
            ->assertJsonPath('data.next_reminder_at', $first->json('data.next_reminder_at'));
        $this->assertEquals($original, $this->stored($member));
    }

    public function test_distinct_b_then_historical_a_are_accepted_under_the_latest_only_contract(): void
    {
        [$member] = $this->member();
        $previous = null;
        foreach (['event-a', 'event-b', 'event-a'] as $index => $id) {
            $this->clock('2026-01-0'.($index + 1).' 00:00:00');
            $result = $this->check($member, $id)->assertOk()->assertJsonPath('data.duplicate', false);
            $this->assertNotSame($previous, $result->json('data.check_in_at'));
            $previous = $result->json('data.check_in_at');
            $this->assertSame($id, $this->stored($member)->last_check_in_request_id);
            $this->record('historical_'.($index + 1), $result, $member);
        }
    }

    public function test_immediate_and_delayed_retries_preserve_the_first_utc_deadline(): void
    {
        [$member] = $this->member();
        $this->clock('2026-01-01 03:15:00');
        $first = $this->check($member, 'first')->assertOk()->assertExactJson(['data' => [
            'member_id' => $member->id,
            'check_in_at' => '2026-01-01T03:15:00+00:00',
            'next_reminder_at' => '2026-01-02T03:15:00+00:00',
            'duplicate' => false,
        ]]);
        $original = $this->stored($member);
        $this->assertSame('first', $original->last_check_in_request_id);
        $this->assertSame('2026-01-01 03:15:00', $original->check_in_at);
        $this->assertSame('2026-01-02 03:15:00', $original->next_reminder_at);

        foreach (['2026-01-01 03:15:00', '2026-01-04 04:00:00'] as $at) {
            $this->clock($at);
            $this->check($member, 'first')->assertOk()
                ->assertExactJson(['data' => array_replace($first->json('data'), ['duplicate' => true])]);
            $this->assertEquals($original, $this->stored($member));
        }
    }

    public function test_reminder_and_check_in_use_current_config_and_preserve_each_others_state(): void
    {
        [$member, $linked, $owner] = $this->member();
        $stale = clone $member;
        Route::bind('member', static fn () => clone $stale);
        $this->clock('2026-01-01 00:00:00');
        Sanctum::actingAs($owner, ['mobile']);
        $reminder = $this->reminder($member, true)->assertOk()->assertExactJson(['data' => [
            'member_id' => $member->id,
            'enabled' => true,
            'frequency_hours' => 168,
            'timezone' => 'Asia/Bangkok',
            'next_reminder_at' => '2026-01-08T00:00:00+00:00',
        ]]);
        $this->record('weekly_settings', $reminder, $member);

        Sanctum::actingAs($linked, ['mobile']);
        $this->clock('2026-01-02 00:00:00');
        $weekly = $this->check($member, 'weekly')->assertOk()
            ->assertJsonPath('data.next_reminder_at', '2026-01-09T00:00:00+00:00');
        $this->assertSame('2026-01-09 00:00:00', $this->stored($member)->next_reminder_at);
        $this->record('weekly_check_in', $weekly, $member);

        $this->clock('2026-01-03 00:00:00');
        $this->reminder($member, false)->assertOk()
            ->assertJsonPath('data.enabled', false)->assertJsonPath('data.next_reminder_at', null);
        $this->assertSame('weekly', $this->stored($member)->last_check_in_request_id);
        $this->assertSame('2026-01-02 00:00:00', $this->stored($member)->check_in_at);
        $this->check($member, 'weekly')->assertOk()->assertJsonPath('data.duplicate', true)
            ->assertJsonPath('data.next_reminder_at', null);
        $disabled = $this->check($member, 'disabled')->assertOk()
            ->assertJsonPath('data.duplicate', false)->assertJsonPath('data.next_reminder_at', null);
        $this->assertNull($this->stored($member)->next_reminder_at);
        $this->record('disabled_check_in', $disabled, $member);
    }

    public function test_stale_binding_does_not_authorize_a_reassigned_or_deleted_member(): void
    {
        [$member] = $this->member();
        $stale = clone $member;
        Route::bind('member', static fn () => clone $stale);
        $replacement = User::factory()->create();
        $member->forceFill(['user_id' => $replacement->id])->save();
        $original = $this->stored($member);

        $this->check($member, 'denied')->assertNotFound();
        $this->reminder($member, false)->assertNotFound();
        $this->assertEquals($original, $this->stored($member));
        $this->assertDatabaseHas('family_members', ['id' => $member->id, 'user_id' => $replacement->id]);

        $member->delete();
        $this->check($member, 'deleted')->assertNotFound();
        $this->reminder($member, false)->assertNotFound();
        $this->assertNull($this->stored($member));
    }

    public function test_middleware_and_validation_reject_invalid_check_ins(): void
    {
        [$member, $linked, $owner] = $this->member();
        $original = $this->stored($member);
        foreach ([[], ['request_id' => 7], ['request_id' => str_repeat('x', 101)]] as $payload) {
            $this->postJson("/api/family-members/{$member->id}/check-in", $payload)
                ->assertUnprocessable()->assertJsonValidationErrors('request_id');
        }
        Sanctum::actingAs($owner, ['mobile']);
        $this->check($member, 'owner')->assertNotFound();
        Sanctum::actingAs($linked, ['other']);
        $this->check($member, 'ability')->assertForbidden();
        $linked->forceFill(['account_status' => 'inactive'])->save();
        Sanctum::actingAs($linked, ['mobile']);
        $this->check($member, 'inactive')->assertForbidden();
        $this->assertEquals($original, $this->stored($member));
    }

    public function test_exception_after_the_write_rolls_back_and_returns_no_success(): void
    {
        [$member] = $this->member();
        $this->clock('2026-01-01 00:00:00');
        $this->check($member, 'original')->assertOk();
        $original = $this->stored($member);
        $observed = null;
        FamilyMember::updated(function (FamilyMember $updated) use (&$observed): void {
            $observed = $this->stored($updated)->last_check_in_request_id;
            throw new \RuntimeException('synthetic failure after update');
        });

        $this->clock('2026-01-03 00:00:00');
        $response = $this->check($member, 'rollback')->assertInternalServerError();
        $response->assertJsonMissingPath('data')->assertDontSee('synthetic failure after update');
        $this->assertSame('rollback', $observed);
        $this->assertEquals($original, $this->stored($member));
        $this->record('rollback_after_write', $response, $member);
    }

    private function reminder(FamilyMember $member, bool $enabled): TestResponse
    {
        return $this->patchJson("/api/family-members/{$member->id}/reminders", [
            'enabled' => $enabled,
            'frequency_hours' => 168,
            'timezone' => 'Asia/Bangkok',
        ]);
    }

    private function member(bool $enabled = true, int $hours = 24): array
    {
        $owner = User::factory()->create();
        $linked = User::factory()->create();
        $group = FamilyGroup::create(['user_id' => $owner->id, 'name' => 'Grup sintetis']);
        $member = $group->members()->create(['name' => 'Anggota sintetis']);
        $member->forceFill([
            'user_id' => $linked->id, 'reminder_enabled' => $enabled, 'reminder_frequency_hours' => $hours,
            'reminder_timezone' => 'Asia/Jakarta',
        ])->save();
        Sanctum::actingAs($linked, ['mobile']);

        return [$member, $linked, $owner];
    }

    private function clock(string $at): void
    {
        $this->travelTo(Carbon::parse($at, 'UTC'));
    }

    private function check(FamilyMember $member, string $id): TestResponse
    {
        return $this->postJson("/api/family-members/{$member->id}/check-in", ['request_id' => $id]);
    }

    private function stored(FamilyMember $member): ?object
    {
        return DB::table('family_members')->where('id', $member->id)->first([
            'check_in_at', 'last_check_in_request_id', 'next_reminder_at', 'reminder_enabled', 'reminder_frequency_hours',
        ]);
    }

    private function record(string $fixture, TestResponse $response, FamilyMember $member, array $extra = []): void
    {
        if ($path = getenv('IMP_CHECK_IN_EVIDENCE')) {
            $stored = (array) $this->stored($member);
            unset($stored['last_check_in_request_id']);
            file_put_contents($path, json_encode([
                'fixture' => $fixture, 'http' => $response->getStatusCode(),
                'response' => $response->json('data'), 'stored' => $stored,
            ] + $extra)."\n", FILE_APPEND | LOCK_EX);
        }
    }
}
