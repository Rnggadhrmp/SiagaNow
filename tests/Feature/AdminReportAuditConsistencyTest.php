<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\AdminRole;
use App\Models\DisasterReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminReportAuditConsistencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_write_rolls_back_when_required_audit_is_vetoed(): void
    {
        $report = $this->reportAsOfficer();
        AdminAuditLog::creating(fn (AdminAuditLog $entry) => $entry->action === 'report.status_changed' ? false : null);

        $this->patch(route('admin.reports.status', $report), ['status' => 'under_review'])
            ->assertServerError();

        $this->assertSame('submitted', $report->fresh()->status);
        $this->assertDatabaseCount('report_status_notifications', 0);
        $this->assertDatabaseMissing('admin_audit_logs', ['action' => 'report.status_changed', 'subject_id' => $report->id]);
    }

    public function test_ai_review_and_attribution_roll_back_when_required_audit_is_vetoed(): void
    {
        $report = $this->reportAsOfficer();
        $analysis = $report->aiAnalysis()->create(['status' => 'completed', 'verification_status' => 'pending']);
        AdminAuditLog::creating(fn (AdminAuditLog $entry) => $entry->action === 'report.ai_verification_changed' ? false : null);

        $this->patch(route('admin.reports.ai-verification', $report), [
            'verification_status' => 'verified', 'verification_notes' => 'Catatan sintetis',
        ])->assertServerError();

        $analysis->refresh();
        $this->assertSame('completed', $analysis->status);
        $this->assertSame('pending', $analysis->verification_status);
        $this->assertNull($analysis->verification_notes);
        $this->assertNull($analysis->verified_by);
        $this->assertNull($analysis->verified_at);
        $this->assertSame('submitted', $report->fresh()->status);
        $this->assertDatabaseMissing('admin_audit_logs', ['action' => 'report.ai_verification_changed', 'subject_id' => $report->id]);
    }

    public function test_same_status_is_a_no_op_and_unfinished_ai_review_is_refused(): void
    {
        $report = $this->reportAsOfficer();
        $report->aiAnalysis()->create(['status' => 'pending', 'verification_status' => 'pending']);

        $this->patch(route('admin.reports.status', $report), ['status' => 'submitted'])
            ->assertRedirect()->assertSessionHas('success', 'Status laporan tidak berubah.');
        $this->patch(route('admin.reports.ai-verification', $report), ['verification_status' => 'verified'])
            ->assertConflict();

        $this->assertSame('submitted', $report->fresh()->status);
        $this->assertSame('pending', $report->aiAnalysis()->value('verification_status'));
        $this->assertDatabaseMissing('admin_audit_logs', ['subject_type' => 'DisasterReport', 'subject_id' => $report->id]);
    }

    public function test_stale_browser_status_update_does_not_replace_newer_status(): void
    {
        $report = $this->reportAsOfficer();
        $officerId = auth()->id();
        $report->aiAnalysis()->create(['status' => 'completed', 'verification_status' => 'pending']);
        $detail = route('admin.reports.show', $report);
        $statusAction = route('admin.reports.status', $report);
        $page = $this->get($detail)->assertOk();
        $revision = $page->viewData('reportStatusRevision');
        $page->assertSee('name="status_revision" value="'.$revision.'"', false);

        $this->from($detail)->patch($statusAction, ['status' => 'under_review', 'status_revision' => $revision])
            ->assertRedirect($detail)->assertSessionHas('success', 'Status laporan diperbarui.');

        $this->from($detail)->patch($statusAction, [
            'status' => 'rejected',
            'status_revision' => $revision,
        ])
            ->assertRedirect($detail)
            ->assertSessionHasErrors('status_revision');

        $this->from($detail)->patch($statusAction, ['status' => 'under_review', 'status_revision' => $revision])
            ->assertRedirect($detail)->assertSessionHas('success', 'Status laporan tidak berubah.');

        $this->assertSame('under_review', $report->fresh()->status);
        $audit = AdminAuditLog::query()->where('action', 'report.status_changed')
            ->where('subject_type', 'DisasterReport')->where('subject_id', $report->id)->sole();
        $this->assertSame($officerId, $audit->actor_user_id);
        $this->assertSame(['from' => 'submitted', 'to' => 'under_review'], $audit->metadata);

        $owner = User::findOrFail($report->user_id);
        $this->actingAs($owner)->get(route('report.status'))->assertOk()
            ->assertSee($report->title)->assertSee('Dalam peninjauan');
        Sanctum::actingAs($owner, ['mobile']);
        $this->getJson(route('api.reports.index'))->assertOk()
            ->assertJsonPath('data.0.id', $report->id)
            ->assertJsonPath('data.0.status', 'under_review')
            ->assertJsonMissingPath('data.0.ai_analysis')
            ->assertJsonMissingPath('data.0.status_revision');
    }

    public function test_status_revision_expires_when_status_cycles_back_within_the_same_second(): void
    {
        $this->freezeTime();
        $report = $this->reportAsOfficer();
        $report->update(['status' => 'under_review']);
        $detail = route('admin.reports.show', $report);
        $statusAction = route('admin.reports.status', $report);
        $revision = $this->get($detail)->assertOk()->viewData('reportStatusRevision');
        $this->patch($statusAction, ['status' => 'verified', 'reason' => 'Pemeriksaan selesai'])->assertRedirect();
        $this->patch($statusAction, ['status' => 'under_review', 'reason' => 'Bukti tambahan'])->assertRedirect();
        $current = $report->fresh();
        $this->assertSame('under_review', $current->status);
        $this->assertSame($report->getRawOriginal('updated_at'), $current->getRawOriginal('updated_at'));

        $this->from($detail)->patch($statusAction, ['status' => 'rejected', 'status_revision' => $revision])
            ->assertRedirect($detail)->assertSessionHasErrors('status_revision');
        $this->assertSame('under_review', $report->fresh()->status);
        $this->assertSame(2, AdminAuditLog::query()->where('action', 'report.status_changed')
            ->where('subject_id', $report->id)->count());
    }

    public static function orderedStatusPairs(): iterable
    {
        $approved = [
            'submitted' => ['under_review'],
            'under_review' => ['verified', 'rejected'],
            'verified' => ['closed', 'under_review'],
            'rejected' => ['closed', 'under_review'],
            'closed' => ['under_review'],
        ];
        foreach ($approved as $from => $allowed) {
            foreach (array_keys($approved) as $to) {
                yield "$from -> $to" => [$from, $to, in_array($to, $allowed, true)];
            }
        }
    }

    #[DataProvider('orderedStatusPairs')]
    public function test_approved_status_matrix(string $from, string $to, bool $allowed): void
    {
        $report = $this->reportAsOfficer();
        $actor = auth()->id();
        $report->update(['status' => $from]);
        $detail = route('admin.reports.show', $report);
        $page = $this->get($detail)->assertOk();
        $this->assertSame($allowed, in_array($to, $page->viewData('reportStatusActions'), true));
        $allowed ? $page->assertSee('<option value="'.$to.'"', false)
            : $page->assertDontSee('<option value="'.$to.'"', false);
        $payload = ['status' => $to];
        if ($from !== $to) {
            $payload['reason'] = '  Sumber sintetis ditinjau  ';
        }
        $response = $this->from($detail)->patch(route('admin.reports.status', $report), $payload)
            ->assertRedirect($detail);
        $audit = AdminAuditLog::query()->where('action', 'report.status_changed')
            ->where('subject_type', 'DisasterReport')->where('subject_id', $report->id);
        if ($allowed) {
            $response->assertSessionHasNoErrors();
            $this->assertSame($to, $report->fresh()->status);
            $entry = $audit->sole();
            $this->assertSame($actor, $entry->actor_user_id);
            $this->assertSame(['from' => $from, 'to' => $to, 'reason' => 'Sumber sintetis ditinjau'], $entry->metadata);
            $this->assertNotNull($entry->created_at);
        } else {
            if ($from !== $to) {
                $response->assertSessionHasErrors('status');
            } else {
                $response->assertSessionHas('success', 'Status laporan tidak berubah.');
            }
            $this->assertSame($from, $report->fresh()->status);
            $this->assertFalse($audit->exists());
        }
    }

    public function test_required_internal_reason_validation_and_owner_disclosure(): void
    {
        $report = $this->reportAsOfficer();
        $report->update(['status' => 'under_review']);
        $action = route('admin.reports.status', $report);
        foreach ([[], ['reason' => '  '], ['reason' => "\u{00a0}"], ['reason' => ['invalid']], ['reason' => str_repeat('a', 2001)]] as $input) {
            $this->patch($action, ['status' => 'rejected', ...$input])->assertSessionHasErrors('reason');
            $this->assertSame('under_review', $report->fresh()->status);
        }
        $this->assertDatabaseMissing('admin_audit_logs', ['subject_type' => 'DisasterReport', 'subject_id' => $report->id]);

        $reason = 'Alasan privat fixture';
        $this->patch($action, ['status' => 'rejected', 'reason' => $reason])->assertRedirect();
        $owner = User::findOrFail($report->user_id);
        $this->actingAs($owner)->get(route('report.status'))->assertOk()
            ->assertSee('Ditolak pada peninjauan')->assertDontSee($reason);
        Sanctum::actingAs($owner, ['mobile']);
        $this->getJson(route('api.reports.index'))->assertOk()
            ->assertJsonPath('data.0.status', 'rejected')->assertDontSee($reason)
            ->assertJsonMissingPath('data.0.reason');
    }

    public function test_report_notices_are_private_and_read_once(): void
    {
        $report = $this->reportAsOfficer();
        $action = route('admin.reports.status', $report);
        foreach (['under_review', 'verified', 'verified'] as $status) {
            $this->patch($action, ['status' => $status, 'reason' => 'Catatan internal'])->assertSessionHasNoErrors();
        }
        $path = '/api/report-notifications';
        $this->assertDatabaseCount('report_status_notifications', 2);
        Sanctum::actingAs(User::findOrFail($report->user_id), ['mobile']);
        $id = $this->getJson($path)->assertOk()->assertJsonPath('unread_count', 2)
            ->assertJsonPath('data.0.status', 'verified')->assertDontSee('Catatan internal')->json('data.0.id');
        Sanctum::actingAs(User::factory()->create(), ['mobile']);
        $this->getJson($path)->assertJsonCount(0, 'data')->assertJsonPath('unread_count', 0);
        $this->postJson("$path/$id/read")->assertNotFound();
        Sanctum::actingAs(User::findOrFail($report->user_id), ['mobile']);
        $this->postJson("$path/$id/read")->assertOk();
        $this->postJson("$path/$id/read")->assertOk();
        $this->getJson($path)->assertJsonPath('unread_count', 1);
    }

    private function reportAsOfficer(): DisasterReport
    {
        $officer = User::factory()->create(['account_status' => 'active']);
        $officer->adminRoles()->attach(AdminRole::query()->where('slug', 'disaster-officer')->firstOrFail());
        $this->actingAs($officer);

        return DisasterReport::create([
            'user_id' => User::factory()->create()->id,
            'title' => 'Laporan uji atomisitas', 'latitude' => 0, 'longitude' => 0,
            'occurred_at' => now(), 'event_type' => 'Banjir', 'damage_level' => 'Rendah',
            'description' => 'Data sintetis pengujian', 'status' => 'submitted',
        ]);
    }
}

