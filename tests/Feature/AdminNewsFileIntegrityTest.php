<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\AdminRole;
use App\Models\NewsArticle;
use App\Models\User;
use Illuminate\Database\Events\TransactionCommitted;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Mockery;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminNewsFileIntegrityTest extends TestCase
{
    use DatabaseMigrations;

    private FilesystemAdapter $disk;
    private User $editor;
    private PDO $pdo;

    public function runDatabaseMigrations(): void
    {
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->pdo = new class('sqlite::memory:') extends PDO
        {
            public bool $failAfterCommit = false;
            public bool $failBeforeCommit = false;

            public function commit(): bool
            {
                if ($this->failBeforeCommit) {
                    $this->failBeforeCommit = false;

                    throw new \RuntimeException('synthetic uncertain commit before write');
                }
                $committed = parent::commit();
                if ($this->failAfterCommit) {
                    $this->failAfterCommit = false;

                    throw new \RuntimeException('synthetic ambiguous commit');
                }

                return $committed;
            }
        };
        DB::connection()->setPdo($this->pdo);
        DB::statement('PRAGMA foreign_keys = ON');
        $this->refreshTestDatabase();
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.debug' => false]);
        $this->disk = Storage::fake('local');
        $this->editor = User::factory()->create();
        $this->editor->adminRoles()->attach(AdminRole::where('slug', 'content-admin')->value('id'));
        $this->actingAs($this->editor);
    }

    #[DataProvider('storageFailures')]
    public function test_failed_replacement_keeps_old_reference_and_bytes(bool $throws): void
    {
        $path = 'news/legacy-fixture.png';
        $this->disk->put($path, 'old synthetic bytes');
        $article = $this->article($path);
        $oldHash = hash('sha256', $this->disk->get($path));
        $adapter = Mockery::mock($this->disk);
        $write = $adapter->shouldReceive('putFileAs')->once();
        if ($throws) {
            $write->andThrow(new \RuntimeException('synthetic storage detail'));
        } else {
            $write->andReturn(false);
        }
        Storage::partialMock()->shouldReceive('disk')->with('local')->andReturn($adapter);

        $response = $this->putJson(route('admin.news.update', $article), $this->payload(true));
        $this->record($throws ? 'replacement_throws' : 'replacement_false', $response, $article->id);

        $response->assertInternalServerError()->assertDontSee('synthetic storage detail');
        $this->assertSame($path, $article->fresh()->image_path);
        $this->assertSame($oldHash, hash('sha256', $this->disk->get($path)));
        $this->assertAuditCount('news.updated', 0);
    }

    public static function storageFailures(): array
    {
        return ['returns false' => [false], 'throws' => [true]];
    }

    public function test_delete_failure_keeps_record_image_and_no_success_audit(): void
    {
        $path = 'news/legacy-fixture.png';
        $this->disk->put($path, 'old synthetic bytes');
        $article = $this->article($path);
        NewsArticle::deleting(static function (): void {
            throw new \RuntimeException('synthetic delete detail');
        });

        $response = $this->deleteJson(route('admin.news.destroy', $article));
        $this->record('delete_db_failure', $response, $article->id);

        $response->assertInternalServerError()->assertDontSee('synthetic delete detail');
        $this->assertDatabaseHas('news_articles', ['id' => $article->id, 'image_path' => $path]);
        $this->disk->assertExists($path);
        $this->assertAuditCount('news.deleted', 0);
    }

    public function test_create_published_with_image_preserves_public_web_mobile_and_provenance(): void
    {
        $this->freezeTime();
        $payload = $this->payload(true);
        $hash = hash_file('sha256', $payload['image']->getPathname());
        $payload['publication_status'] = 'published';
        $payload['source_name'] = 'Sumber sintetis';
        $payload['source_url'] = 'https://source.example.test/berita';
        $payload['image_alt'] = 'Ilustrasi sintetis';
        $response = $this->post(route('admin.news.store'), $payload);
        $article = NewsArticle::sole();
        $response->assertRedirect(route('admin.news.edit', $article))->assertSessionHas('success');
        $this->assertStringStartsWith('news/managed/', $article->image_path);
        $this->assertSame($hash, hash('sha256', $this->disk->get($article->image_path)));
        $this->assertSame($this->editor->id, $article->author_user_id);
        $this->assertDatabaseHas('admin_audit_logs', [
            'action' => 'news.created', 'subject_id' => $article->id, 'actor_user_id' => $this->editor->id,
        ]);

        $this->travel(2)->seconds();
        $this->get(route('berita-kebencanaan'))->assertOk()->assertSee($article->title);
        $this->get(route('news.show', $article->slug))->assertOk()->assertSee('Sumber sintetis')
            ->assertSee(route('news.media', $article));
        $this->getJson(route('api.news'))->assertOk()->assertJsonPath('data.0.source', 'Sumber sintetis')
            ->assertJsonPath('data.0.is_simulated', false)
            ->assertJsonPath('data.0.image_url', route('news.media', $article));
        $this->record('create_with_image', $response, $article->id);
    }

    public function test_no_image_is_allowed_and_publication_validation_precedes_storage(): void
    {
        $invalid = array_replace($this->payload(true), ['publication_status' => 'published']);
        $this->postJson(route('admin.news.store'), $invalid)->assertUnprocessable()
            ->assertJsonValidationErrors('source_url');
        $this->postJson(route('admin.news.store'), array_replace($this->payload(), [
            'image' => UploadedFile::fake()->create('not-image.txt'),
        ]))->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->assertSame([], $this->disk->allFiles());
        $this->assertDatabaseCount('news_articles', 0);

        $response = $this->post(route('admin.news.store'), array_replace($this->payload(), [
            'publication_status' => 'published', 'is_simulation' => true,
        ]));
        $article = NewsArticle::sole();
        $response->assertRedirect(route('admin.news.edit', $article));
        $this->assertNull($article->image_path);
        $this->getJson(route('api.news'))->assertOk()->assertJsonPath('data.0.is_simulated', true)
            ->assertJsonPath('data.0.source', 'Contoh Data SiagaNow')->assertJsonPath('data.0.image_url', null);
        $this->record('create_without_image', $response, $article->id);
    }

    public function test_media_visibility_tracks_publication_and_admin_permission(): void
    {
        config(['siaganow.demo_mode' => false]);
        $public = Storage::fake('public');
        $photo = UploadedFile::fake()->image('fixture.png');
        $bytes = file_get_contents($photo->getPathname());
        $this->post(route('admin.news.store'), array_replace($this->payload(), ['image' => $photo, 'is_simulation' => true]))
            ->assertRedirect();
        $article = NewsArticle::sole();
        $preview = route('admin.news.media', $article);
        $media = route('news.media', $article);
        $this->disk->assertExists($article->image_path);
        $public->assertMissing($article->image_path);
        $this->get(route('admin.news.edit', $article))->assertOk()->assertSee($preview);
        $previewResponse = $this->get($preview)->assertOk()->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $previewResponse->headers->get('Cache-Control'));
        $this->assertSame($bytes, $previewResponse->streamedContent());
        $this->get($media)->assertNotFound();
        $this->getJson(route('api.news'))->assertJsonCount(0, 'data');

        $viewer = User::factory()->create();
        $viewer->adminRoles()->attach(AdminRole::where('slug', 'disaster-officer')->value('id'));
        $this->actingAs($viewer)->get($preview)->assertForbidden();
        auth('web')->logout();
        $this->get($preview)->assertRedirect(route('admin.login'));

        foreach (['published', 'draft', 'published', 'archived'] as $state) {
            $this->actingAs($this->editor)->patch(route('admin.news.publication', $article), [
                'publication_status' => $state,
            ])->assertRedirect();
            auth('web')->logout();
            if ($state === 'published') {
                $response = $this->get($media)->assertOk();
                $this->assertSame($bytes, $response->streamedContent());
                $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
                $this->getJson(route('api.news'))->assertJsonPath('data.0.image_url', $media);
            } else {
                $this->get($media)->assertNotFound();
                $this->getJson(route('api.news'))->assertJsonCount(0, 'data');
            }
        }
        $this->actingAs($this->editor)->delete(route('admin.news.destroy', $article))->assertRedirect();
        $this->get($preview)->assertNotFound();
        $this->disk->assertMissing($article->image_path);
    }

    public function test_legacy_relocation_preserves_bytes_and_conflicts_leave_public_copy_intact(): void
    {
        $public = Storage::fake('public');
        $path = 'news/legacy-fixture.png';
        $photo = UploadedFile::fake()->image('fixture.png');
        $bytes = file_get_contents($photo->getPathname());
        $public->put($path, $bytes);
        $article = $this->article($path);
        $media = route('news.media', $article);
        $this->get($media)->assertNotFound();
        $this->get(route('admin.news.media', $article))->assertOk();
        $this->artisan('news:privatize-media')->assertSuccessful();
        $public->assertExists($path);
        $this->disk->assertMissing($path);

        $this->disk->put($path, 'different destination bytes');
        $this->artisan('news:privatize-media', ['--apply' => true])->assertFailed();
        $this->assertSame($bytes, $public->get($path));
        $this->assertSame('different destination bytes', $this->disk->get($path));

        $this->disk->delete($path);
        $this->artisan('news:privatize-media', ['--apply' => true])->assertSuccessful();
        $this->artisan('news:privatize-media', ['--apply' => true])->assertSuccessful();
        $public->assertMissing($path);
        $this->assertSame($bytes, $this->disk->get($path));
        $this->assertSame($path, $article->fresh()->image_path);
        $response = $this->get(route('admin.news.media', $article))->assertOk();
        $this->assertSame($bytes, $response->streamedContent());
        $this->get($media)->assertNotFound();
    }

    public function test_media_rejects_noncanonical_stored_path(): void
    {
        $article = $this->article('news/../private-fixture.png');
        $article->update(['publication_status' => 'published', 'published_at' => now()->subMinute()]);
        $this->get(route('news.media', $article))->assertNotFound();
        $this->get(route('admin.news.media', $article))->assertNotFound();
        $this->getJson(route('api.news'))->assertJsonPath('data.0.image_url', null);
    }

    #[DataProvider('storageFailures')]
    public function test_creation_storage_failure_removes_only_partial_attempt_bytes(bool $throws): void
    {
        $this->disk->put('avatars/unrelated.png', 'unchanged');
        $adapter = Mockery::mock($this->disk);
        $adapter->shouldReceive('putFileAs')->once()->andReturnUsing(function ($directory, $image, $filename) use ($throws) {
            $this->disk->put($directory.'/'.$filename, 'synthetic partial bytes');
            if ($throws) {
                throw new \RuntimeException('synthetic private file detail');
            }

            return false;
        });
        Storage::partialMock()->shouldReceive('disk')->with('local')->andReturn($adapter);

        $response = $this->postJson(route('admin.news.store'), $this->payload(true));
        $response->assertInternalServerError()->assertDontSee('synthetic private file detail');
        $this->assertSame(['avatars/unrelated.png'], $this->disk->allFiles());
        $this->assertDatabaseCount('news_articles', 0);
        $this->assertAuditCount('news.created', 0);
        $this->record($throws ? 'create_throws' : 'create_false', $response);
    }

    public function test_confirmed_create_rollback_compensates_staged_file_after_database_insert_error(): void
    {
        DB::unprepared("CREATE TEMP TRIGGER deny_news_insert BEFORE INSERT ON news_articles
            BEGIN SELECT RAISE(ABORT, 'synthetic insert detail'); END");

        $response = $this->postJson(route('admin.news.store'), $this->payload(true));
        $response->assertInternalServerError()->assertDontSee('synthetic insert detail')->assertDontSee('INSERT');
        $this->assertSame([], $this->disk->allFiles());
        $this->assertDatabaseCount('news_articles', 0);
        $this->assertAuditCount('news.created', 0);
        $this->assertFalse($this->pdo->inTransaction());
        $this->record('create_rollback', $response);
    }

    public function test_audit_insert_error_rolls_back_successful_article_insert_and_compensates(): void
    {
        DB::unprepared("CREATE TEMP TRIGGER deny_news_audit BEFORE INSERT ON admin_audit_logs
            BEGIN SELECT RAISE(ABORT, 'synthetic audit insert detail'); END");

        $response = $this->postJson(route('admin.news.store'), $this->payload(true));
        $response->assertInternalServerError()->assertDontSee('synthetic audit insert detail');
        $this->assertSame([], $this->disk->allFiles());
        $this->assertDatabaseCount('news_articles', 0);
        $this->assertAuditCount('news.created', 0);
        $this->record('create_audit_rollback', $response);
    }

    public function test_replacement_deletes_superseded_file_only_after_actual_commit(): void
    {
        $old = $this->ownedPath();
        $this->disk->put($old, 'old synthetic bytes');
        $article = $this->article($old);
        $adapter = Mockery::mock($this->disk);
        $adapter->shouldReceive('delete')->with($old)->once()->andReturnUsing(function () use ($article, $old) {
            $this->assertFalse($this->pdo->inTransaction());
            $this->assertNotSame($old, $article->fresh()->image_path);
            $this->assertAuditCount('news.updated', 1);

            return $this->disk->delete($old);
        });
        Storage::partialMock()->shouldReceive('disk')->with('local')->andReturn($adapter);

        $payload = $this->payload(true);
        $newHash = hash_file('sha256', $payload['image']->getPathname());
        $response = $this->put(route('admin.news.update', $article), $payload);
        $response->assertRedirect()->assertSessionHas('success');
        $new = $article->fresh()->image_path;
        $this->assertSame($newHash, hash('sha256', $this->disk->get($new)));
        $this->disk->assertMissing($old);
        $this->record('replace_committed', $response, $article->id);
    }

    public function test_update_failure_after_sql_keeps_old_record_and_compensates_replacement(): void
    {
        $old = $this->ownedPath();
        $this->disk->put($old, 'old synthetic bytes');
        $article = $this->article($old);
        NewsArticle::updated(static function (): void {
            throw new \RuntimeException('synthetic update detail');
        });

        $response = $this->putJson(route('admin.news.update', $article), $this->payload(true));
        $response->assertInternalServerError()->assertDontSee('synthetic update detail');
        $this->assertSame($old, $article->fresh()->image_path);
        $this->assertSame('Berita sintetis', $article->fresh()->title);
        $this->assertSame('old synthetic bytes', $this->disk->get($old));
        $this->assertSame([$old], $this->disk->allFiles());
        $this->assertAuditCount('news.updated', 0);
        $this->record('replace_rollback', $response, $article->id);
    }

    public function test_update_without_replacement_keeps_image_and_missing_image_can_be_replaced(): void
    {
        $old = $this->ownedPath();
        $this->disk->put($old, 'old synthetic bytes');
        $article = $this->article($old);

        $response = $this->put(route('admin.news.update', $article), $this->payload());
        $response->assertRedirect()->assertSessionHas('success');
        $this->assertSame($old, $article->fresh()->image_path);
        $this->assertSame('old synthetic bytes', $this->disk->get($old));
        $this->record('no_replacement', $response, $article->id);

        $this->disk->delete($old);
        $replacement = $this->put(route('admin.news.update', $article), $this->payload(true));
        $replacement->assertRedirect()->assertSessionHas('success');
        $this->disk->assertExists($article->fresh()->image_path);
        $this->record('old_missing', $replacement, $article->id);
    }

    public function test_delete_rolls_back_if_audit_is_cancelled_and_cleanup_only_runs_when_committed(): void
    {
        $old = $this->ownedPath();
        $this->disk->put($old, 'old synthetic bytes');
        $article = $this->article($old);
        $allowAudit = false;
        AdminAuditLog::creating(function (AdminAuditLog $row) use (&$allowAudit) {
            if ($row->action === 'news.deleted' && ! $allowAudit) {
                return false;
            }
        });

        $failure = $this->deleteJson(route('admin.news.destroy', $article));
        $failure->assertInternalServerError();
        $this->disk->assertExists($old);
        $this->assertNotNull($article->fresh());
        $this->assertAuditCount('news.deleted', 0);
        $this->record('delete_audit_rollback', $failure, $article->id);

        $allowAudit = true;
        $adapter = Mockery::mock($this->disk);
        $adapter->shouldReceive('delete')->with($old)->once()->andReturnUsing(function () use ($article, $old) {
            $this->assertFalse($this->pdo->inTransaction());
            $this->assertNull($article->fresh());
            $this->assertAuditCount('news.deleted', 1);

            return $this->disk->delete($old);
        });
        Storage::partialMock()->shouldReceive('disk')->with('local')->andReturn($adapter);
        $response = $this->delete(route('admin.news.destroy', $article));
        $response->assertRedirect(route('admin.news.index'))->assertSessionHas('success');
        $this->disk->assertMissing($old);
        $this->record('delete_committed', $response, $article->id);
    }

    public function test_delete_retains_shared_external_legacy_and_unrelated_paths(): void
    {
        $shared = $this->ownedPath();
        $legacy = 'news/legacy-fixture.png';
        $unrelated = 'avatars/unrelated.png';
        foreach ([$shared, $legacy, $unrelated] as $path) {
            $this->disk->put($path, 'synthetic retained bytes');
        }

        $peer = $this->article('/'.$shared, 'peer');
        foreach ([$shared, 'https://external.example.test/'.$unrelated, $legacy, $unrelated, 'news/../'.$unrelated] as $path) {
            $article = $this->article($path);
            $this->delete(route('admin.news.destroy', $article))->assertRedirect(route('admin.news.index'));
            $this->assertNull($article->fresh());
        }
        $this->disk->assertExists([$shared, $legacy, $unrelated]);
        $this->assertSame('/'.$shared, $peer->fresh()->image_path);
        $this->assertAuditCount('news.deleted', 5);
    }

    #[DataProvider('storageFailures')]
    public function test_post_commit_cleanup_failure_keeps_committed_delete_and_audit(bool $throws): void
    {
        $old = $this->ownedPath();
        $this->disk->put($old, 'old synthetic bytes');
        $article = $this->article($old);
        Log::spy();
        $adapter = Mockery::mock($this->disk);
        $deletion = $adapter->shouldReceive('delete')->with($old)->once();
        if ($throws) {
            $deletion->andThrow(new \RuntimeException('synthetic private cleanup detail'));
        } else {
            $deletion->andReturn(false);
        }
        Storage::partialMock()->shouldReceive('disk')->with('local')->andReturn($adapter);

        $response = $this->delete(route('admin.news.destroy', $article));
        $response->assertRedirect(route('admin.news.index'))->assertSessionHas('success');
        $this->assertNull($article->fresh());
        $this->assertAuditCount('news.deleted', 1);
        $this->disk->assertExists($old);
        Log::shouldHaveReceived('warning')->once()->with('Admin news mutation diagnostic', ['reason' => 'committed_cleanup_failed']);
        $this->record($throws ? 'cleanup_throws' : 'cleanup_false', $response, $article->id);
    }

    public function test_ambiguous_commit_retains_both_paths_even_after_a_later_commit(): void
    {
        $old = $this->ownedPath();
        $this->disk->put($old, 'old synthetic bytes');
        $article = $this->article($old);
        $this->pdo->failAfterCommit = true;

        $response = $this->putJson(route('admin.news.update', $article), $this->payload(true));
        $response->assertServiceUnavailable()->assertDontSee('synthetic ambiguous commit');
        $this->assertFalse($this->pdo->inTransaction());
        $replacement = $article->fresh()->image_path;
        $this->assertNotSame($old, $replacement);
        $this->disk->assertExists([$old, $replacement]);
        $this->assertAuditCount('news.updated', 1);

        DB::transaction(static fn () => DB::select('SELECT 1'));
        $this->disk->assertExists([$old, $replacement]);
        $this->record('commit_ambiguous', $response, $article->id);
    }

    public function test_ambiguous_commit_with_open_transaction_releases_it_without_deleting_either_image(): void
    {
        $old = $this->ownedPath();
        $this->disk->put($old, 'old synthetic bytes');
        $article = $this->article($old);
        $this->pdo->failBeforeCommit = true;

        $response = $this->putJson(route('admin.news.update', $article), $this->payload(true));
        $response->assertServiceUnavailable()->assertDontSee('synthetic uncertain commit before write');
        $this->assertFalse($this->pdo->inTransaction());
        $this->assertSame($old, $article->fresh()->image_path);
        $this->assertAuditCount('news.updated', 0);
        $this->assertCount(2, $this->disk->allFiles());
        $this->disk->assertExists($old);
        $this->record('commit_ambiguous_open', $response, $article->id);
    }

    public function test_revoked_permission_after_upload_discards_new_image_without_mutation(): void
    {
        $old = $this->ownedPath();
        $this->disk->put($old, 'old synthetic bytes');
        $article = $this->article($old);
        $adapter = Mockery::mock($this->disk);
        $adapter->shouldReceive('putFileAs')->once()->andReturnUsing(function ($directory, $image, $name) {
            $this->editor->adminRoles()->detach();

            return $this->disk->putFileAs($directory, $image, $name);
        });
        Storage::partialMock()->shouldReceive('disk')->with('local')->andReturn($adapter);

        $response = $this->putJson(route('admin.news.update', $article), $this->payload(true));
        $response->assertForbidden();
        $this->assertSame([$old], $this->disk->allFiles());
        $this->assertSame($old, $article->fresh()->image_path);
        $this->assertAuditCount('news.updated', 0);
        $this->record('permission_revoked', $response, $article->id);
    }

    public function test_committed_observer_error_preserves_success_and_completes_cleanup(): void
    {
        $old = $this->ownedPath();
        $this->disk->put($old, 'old synthetic bytes');
        $article = $this->article($old);
        DB::connection()->getEventDispatcher()->listen(TransactionCommitted::class, static function (): void {
            throw new \RuntimeException('synthetic observer detail');
        });

        $response = $this->delete(route('admin.news.destroy', $article));
        $response->assertRedirect(route('admin.news.index'))->assertSessionHas('success');
        $this->assertNull($article->fresh());
        $this->assertAuditCount('news.deleted', 1);
        $this->disk->assertMissing($old);
        $this->record('committed_observer_failed', $response, $article->id);
    }

    public function test_stale_bound_article_uses_the_current_superseded_image(): void
    {
        $original = $this->ownedPath();
        $competing = $this->ownedPath();
        $this->disk->put($original, 'old synthetic bytes');
        $this->disk->put($competing, 'competing synthetic bytes');
        $article = $this->article($original);
        $adapter = Mockery::mock($this->disk);
        $adapter->shouldReceive('putFileAs')->once()->andReturnUsing(function ($directory, $image, $name) use ($article, $competing) {
            $this->assertFalse($this->pdo->inTransaction());
            $article->fresh()->update(['image_path' => $competing]);

            return $this->disk->putFileAs($directory, $image, $name);
        });
        Storage::partialMock()->shouldReceive('disk')->with('local')->andReturn($adapter);

        $response = $this->put(route('admin.news.update', $article), $this->payload(true));
        $response->assertRedirect()->assertSessionHas('success');
        $this->disk->assertExists([$original, $article->fresh()->image_path]);
        $this->disk->assertMissing($competing);
        $this->record('fresh_locked_update', $response, $article->id);
    }

    public function test_competing_deletion_compensates_replacement_without_resurrecting_article(): void
    {
        $old = $this->ownedPath();
        $this->disk->put($old, 'old synthetic bytes');
        $article = $this->article($old);
        $adapter = Mockery::mock($this->disk);
        $adapter->shouldReceive('putFileAs')->once()->andReturnUsing(function ($directory, $image, $name) use ($article) {
            $article->fresh()->delete();

            return $this->disk->putFileAs($directory, $image, $name);
        });
        Storage::partialMock()->shouldReceive('disk')->with('local')->andReturn($adapter);

        $response = $this->putJson(route('admin.news.update', $article), $this->payload(true));
        $response->assertNotFound();
        $this->assertNull($article->fresh());
        $this->assertSame([$old], $this->disk->allFiles());
        $this->assertAuditCount('news.updated', 0);
        $this->record('competing_delete', $response, $article->id);
    }

    private function ownedPath(): string
    {
        return 'news/managed/'.Str::uuid().'/image.png';
    }

    private function article(?string $path, string $slug = 'berita-sintetis'): NewsArticle
    {
        return NewsArticle::create([
            'title' => 'Berita sintetis', 'slug' => $slug, 'category' => 'Uji',
            'summary' => 'Ringkasan', 'body' => 'Isi', 'publication_status' => 'draft',
            'image_path' => $path, 'author_user_id' => $this->editor->id,
        ]);
    }

    private function payload(bool $withImage = false): array
    {
        $payload = [
            'title' => 'Berita baru sintetis', 'category' => 'Uji', 'summary' => 'Ringkasan',
            'body' => 'Isi', 'publication_status' => 'draft',
        ];
        if ($withImage) {
            $payload['image'] = UploadedFile::fake()->image('fixture.png', 5, 7);
        }

        return $payload;
    }

    private function assertAuditCount(string $action, int $count): void
    {
        $this->assertSame($count, AdminAuditLog::where('action', $action)->count());
    }

    private function record(string $fixture, TestResponse $response, ?int $articleId = null): void
    {
        if ($path = getenv('IMP_NEWS_EVIDENCE')) {
            $article = NewsArticle::find($articleId);
            $files = [];
            foreach ($this->disk->allFiles() as $file) {
                $files[$file] = hash('sha256', $this->disk->get($file));
            }
            file_put_contents($path, json_encode([
                'fixture' => $fixture, 'http' => $response->getStatusCode(),
                'message' => (json_decode($response->getContent(), true)['message'] ?? null), 'row' => $article?->only(['title', 'image_path', 'publication_status']),
                'files_sha256' => $files, 'audits' => AdminAuditLog::whereLike('action', 'news.%')->pluck('action'),
            ], JSON_THROW_ON_ERROR)."\n", FILE_APPEND | LOCK_EX);
        }
    }
}
