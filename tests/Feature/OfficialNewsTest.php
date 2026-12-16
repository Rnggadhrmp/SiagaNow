<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\AdminRole;
use App\Models\NewsArticle;
use App\Models\User;
use App\Services\OfficialNewsCatalog;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

final class OfficialNewsTest extends TestCase
{
    use DatabaseMigrations;

    public function test_published_import_preserves_dates_and_survives_editorial_changes(): void
    {
        $this->freezeSecond();
        $this->artisan('news:import-official', ['--publish' => true])
            ->expectsOutput('Artikel baru: 6; artikel yang dilewati: 0.')->assertSuccessful();
        $article = NewsArticle::where('source_name', 'BNPB')->oldest('id')->firstOrFail();
        $this->assertSame('2026-11-23', $article->officialSource()['date']);
        $this->assertSame(now()->toIso8601String(), $article->published_at->toIso8601String());
        $this->assertNull($article->image_path);
        $this->get(route('berita-kebencanaan'))->assertOk()->assertSee('Arsip sumber · 2026-11-23');
        $this->get(route('news.show', $article->slug))
            ->assertOk()->assertSee('Arsip sumber resmi')->assertSee($article->source_url);

        $this->actingAs($this->editor())->put(route('admin.news.update', $article), $this->payload($article, [
            'title' => '<script>Editorial</script>', 'summary' => 'Ringkasan disunting',
        ]))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($article->slug, $article->fresh()->slug);
        $this->get(route('news.show', $article->slug))->assertOk()
            ->assertSee('<script>Editorial</script>')->assertDontSee('<script>Editorial</script>', false);
        $this->artisan('news:import-official', ['--publish' => true])
            ->expectsOutput('Artikel baru: 0; artikel yang dilewati: 6.')->assertSuccessful();
        $this->assertSame('Ringkasan disunting', $article->fresh()->summary);
        $this->getJson(route('api.news'))->assertOk()->assertJsonFragment([
            'summary' => 'Ringkasan disunting',
            'official_source' => [
                'publisher' => 'bnpb',
                'published_on' => '2026-11-23',
                'url' => $article->source_url,
                'classification' => 'Kesiapsiagaan dan respons',
                'is_archive' => true,
            ],
        ]);
        $this->assertDatabaseCount('news_articles', 6);
    }

    public function test_draft_publish_archive_and_simulation_are_distinct(): void
    {
        config(['siaganow.demo_mode' => true]);
        $this->getJson(route('api.news'))->assertJsonPath('data_type', 'simulation');
        $this->artisan('news:import-official')->assertSuccessful();
        $article = NewsArticle::where('source_name', 'BNPB')->oldest('id')->firstOrFail();
        $this->get(route('news.show', $article->slug))->assertNotFound();
        $this->getJson(route('api.news'))->assertJsonPath('data_type', 'unavailable');
        $this->actingAs(User::factory()->create())->patch(route('admin.news.publication', $article), [
            'publication_status' => 'published',
        ])->assertForbidden();

        $this->actingAs($this->editor())->patch(route('admin.news.publication', $article), [
            'publication_status' => 'published',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'news.publication_changed']);
        $this->get(route('news.show', $article->slug))->assertOk();
        $this->putJson(route('admin.news.update', $article), $this->payload($article->fresh(), [
            'is_simulation' => true,
        ]))->assertUnprocessable()->assertJsonValidationErrors('source_url');

        $simulation = NewsArticle::create(array_replace($this->payload($article->fresh()), [
            'title' => 'Latihan sintetis', 'slug' => 'contoh-sintetis', 'is_simulation' => true, 'published_at' => now(),
        ]));
        $response = $this->getJson(route('api.news'))->assertOk()->assertJsonPath('data_type', 'database');
        $items = collect($response->json('data'))->keyBy('id');
        $this->assertFalse($items[$article->id]['is_simulated']);
        $this->assertSame('BNPB', $items[$article->id]['source']);
        $this->assertTrue($items[$simulation->id]['is_simulated']);
        $this->assertSame('Contoh Data SiagaNow', $items[$simulation->id]['source']);
        $this->assertNull($items[$simulation->id]['source_url']);
        $this->assertArrayNotHasKey('official_source', $items[$simulation->id]);
        $this->assertSame([
            'id', 'title', 'summary', 'published_at', 'location', 'source', 'source_url',
            'image_url', 'image_caption', 'is_simulated', 'url', 'official_source',
        ], array_keys($items[$article->id]));
        $this->putJson(route('admin.news.update', $simulation), $this->payload($simulation))
            ->assertUnprocessable()->assertJsonValidationErrors('is_simulation');
        $simulation->delete();
        $this->patch(route('admin.news.publication', $article), ['publication_status' => 'archived'])->assertRedirect();
        $this->artisan('news:import-official', ['--publish' => true])->assertSuccessful();
        $this->get(route('news.show', $article->slug))->assertNotFound();
        $this->get(route('berita-kebencanaan'))->assertOk()->assertDontSee($article->title);
        $this->getJson(route('api.news'))->assertJsonPath('data_type', 'unavailable')->assertJsonCount(0, 'data');
    }

    public function test_publication_rolls_back_when_audit_is_vetoed(): void
    {
        $this->artisan('news:import-official')->assertSuccessful();
        $article = NewsArticle::where('source_name', 'BNPB')->oldest('id')->firstOrFail();
        AdminAuditLog::creating(fn () => false);

        $this->actingAs($this->editor())->patch(route('admin.news.publication', $article), [
            'publication_status' => 'published',
        ])->assertStatus(500);
        $this->assertSame('draft', $article->fresh()->publication_status);
        $this->assertDatabaseCount('admin_audit_logs', 0);
    }

    public function test_catalog_rejects_invalid_identities_and_legacy_links_are_safe(): void
    {
        config(['siaganow.demo_mode' => false]);
        $catalog = app(OfficialNewsCatalog::class);
        foreach ([
            'http://bmkg.go.id/berita/artikel',
            'https://bmkg.go.id.fake.test/berita/artikel',
            'https://sub.bmkg.go.id/berita/artikel',
            'https://user@bmkg.go.id/berita/artikel',
            'https://bmkg.go.id@fake.test/berita/artikel',
            'https://bmkg.go.id:443/berita/artikel',
            'https://bmkg.go.id/berita/',
            'https://bmkg.go.id/berita/%2e%2e',
            'https://bmkg.go.id/berita/artikel?redirect=x',
            'https:///bmkg.go.id/berita/artikel',
        ] as $url) {
            $this->assertFalse($catalog->isArticleUrl($url, 'bmkg'), $url);
        }
        $this->assertFalse($catalog->isArticleUrl('https://bmkg.go.id/berita/artikel', 'bnpb'));
        $this->assertTrue($catalog->isArticleUrl('https://bmkg.go.id/berita/artikel', 'bmkg'));
        $this->assertSame('http://legitimate.test/artikel', OfficialNewsCatalog::safeLink('http://legitimate.test/artikel'));
        $this->actingAs($this->editor())->postJson(route('admin.news.store'), [
            'title' => 'Sumber keliru', 'category' => 'Mitigasi', 'summary' => 'Ringkasan', 'body' => 'Isi',
            'source_name' => 'BMKG', 'source_url' => 'https://bmkg.go.id.fake.test/berita/artikel',
            'publication_status' => 'published',
        ])->assertUnprocessable()->assertJsonValidationErrors('source_url');
        config(['official_news.articles' => []]);
        $this->artisan('news:import-official')->expectsOutput('Katalog berita resmi kosong.')->assertFailed();
        $this->getJson(route('api.news'))->assertJsonPath('data_type', 'unavailable');
        config(['official_news.articles' => [[
            'publisher' => 'bmkg', 'url' => 'https://bmkg.go.id.fake.test/berita/artikel', 'title' => 'Artikel',
            'date' => '2026-01-01', 'category' => 'Kesiapsiagaan', 'location' => 'Padang', 'summary' => 'Ringkasan',
        ]]]);
        $this->artisan('news:import-official')->assertFailed();
        $this->assertDatabaseCount('news_articles', 0);
        $article = NewsArticle::create([
            'title' => 'Sumber lama', 'slug' => 'sumber-lama', 'category' => 'Mitigasi', 'summary' => 'Ringkasan', 'body' => 'Isi',
            'source_name' => 'Sumber lama', 'source_url' => 'javascript:alert(1)', 'publication_status' => 'published',
            'published_at' => now(),
        ]);
        $this->get(route('news.show', $article->slug))->assertOk()->assertDontSee('javascript:alert(1)', false);
        $this->getJson(route('api.news'))->assertJsonPath('data.0.source_url', null);
    }

    private function editor(): User
    {
        $user = User::factory()->create();
        $user->adminRoles()->attach(AdminRole::where('slug', 'content-admin')->sole());
        return $user;
    }

    private function payload(NewsArticle $article, array $overrides = []): array
    {
        return array_replace($article->only(['title', 'category', 'summary', 'body', 'source_name', 'source_url']), [
            'publication_status' => 'published', 'is_simulation' => false,
        ], $overrides);
    }
}
