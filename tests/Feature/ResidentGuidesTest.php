<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class ResidentGuidesTest extends TestCase
{
    use \Illuminate\Foundation\Testing\RefreshDatabase;

    public function test_public_catalog_supports_older_articles_and_honest_empty_zones(): void
    {
        $this->getJson('/api/hazard-zones')->assertOk()->assertJsonPath('state', 'empty')->assertJsonCount(0, 'features');
        $this->getJson('/api/news?page=0')->assertUnprocessable();
        foreach (range(1, 51) as $i) {
            \App\Models\NewsArticle::create([
                'title' => "Artikel $i", 'slug' => "artikel-$i", 'category' => 'Banjir',
                'summary' => 'Ringkasan uji', 'body' => 'Isi berita uji', 'source_name' => 'Uji',
                'is_simulation' => false, 'publication_status' => 'published', 'published_at' => today(),
            ]);
        }
        $this->getJson('/api/news')->assertOk()->assertJsonCount(50, 'data')->assertJsonPath('next_page', 2);
        $this->getJson('/api/news?page=2')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Artikel 1')->assertJsonPath('next_page', null);
    }

    public function test_guides_match_native_content_and_preserve_web_sections(): void
    {
        Http::preventStrayRequests();
        $topics = $this->getJson('/api/preparedness')->assertOk()->json('topics');
        foreach (['banjir' => 'informasi-banjir', 'longsor' => 'informasi-longsor', 'siaga' => 'panduan-kesiapsiagaan'] as $key => $slug) {
            $page = $this->get('/'.$slug)->assertOk();
            foreach ($topics[$key]['sections'] as $section) {
                $page->assertSeeText($section['title'])->assertSeeText(end($section['items']));
            }
        }
        $this->assertCount(6, $topics['siaga']['sections'][3]['items']);
    }
}
