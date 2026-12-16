<?php

namespace Tests\Feature;

use App\Models\NewsArticle;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

final class NewsNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_news_listing_and_published_detail_indicate_current_page_and_section(): void
    {
        $article = $this->article('artikel-sintetis', 'published', now()->subDay());
        $listing = $this->get(route('berita-kebencanaan'))->assertOk()->assertSee($article->title);
        $detail = $this->get(route('news.show', $article->slug))->assertOk()->assertSee($article->title);

        // Export only guest responses with synthetic fixture content when explicitly requested.
        if ($directory = getenv('SIAGANOW_NEWS_NAV_HTML_DIR')) {
            file_put_contents($directory.'/listing.html', $listing->getContent());
            file_put_contents($directory.'/detail.html', $detail->getContent());
        }

        $this->assertNavigation($listing, false, 'page');
        $this->assertNavigation($detail, false, 'location');
    }

    public function test_draft_future_and_missing_articles_remain_unavailable(): void
    {
        $draft = $this->article('draf-sintetis', 'draft', now()->subDay());
        $scheduled = $this->article('terjadwal-sintetis', 'published', now()->addDay());

        $this->get(route('berita-kebencanaan'))->assertOk()
            ->assertDontSee($draft->title)->assertDontSee($scheduled->title);
        foreach ([$draft->slug, $scheduled->slug, 'tidak-ada'] as $slug) {
            $this->get(route('news.show', $slug))->assertNotFound();
        }
    }

    public function test_other_routes_keep_their_existing_navigation_states(): void
    {
        Http::fake();
        $home = $this->assertNavigation($this->get(route('home'))->assertOk(), false, null);
        $this->assertSame(1, $home->query('//nav/a[@aria-current="page" and @href="'.route('home').'"]')->length);

        foreach (['informasi-banjir', 'informasi-longsor', 'statistik-kejadian', 'panduan-kesiapsiagaan'] as $route) {
            $nav = $this->assertNavigation($this->get(route($route))->assertOk(), true, null);
            $this->assertSame(1, $nav->query('//div[@id="sn-other-panel"]//a[@aria-current="page" and @href="'.route($route).'"]')->length);
        }
    }

    private function assertNavigation(TestResponse $response, bool $sectionActive, ?string $newsCurrent): DOMXPath
    {
        $document = new DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $nav = new DOMXPath($document);
        $prefix = '//nav[@aria-label="Navigasi utama"]';
        $groups = $nav->query($prefix.'/div[contains(concat(" ", normalize-space(@class), " "), " sn-site-other ")]');
        $this->assertSame(1, $groups->length);
        $this->assertInstanceOf(DOMElement::class, $group = $groups->item(0));
        $this->assertSame(
            $sectionActive,
            in_array('is-active', explode(' ', trim($group->getAttribute('class'))), true),
            'Other must reflect the current section.',
        );
        $this->assertSame(1, $nav->query($prefix.'//button[@data-sn-other-trigger and @type="button" and @aria-controls="sn-other-panel" and @aria-expanded="false"]')->length);
        $this->assertSame(1, $nav->query($prefix.'//div[@id="sn-other-panel" and @data-sn-other-panel and @hidden]')->length);
        $primary = $nav->query($prefix.'/a');
        $this->assertSame(['Beranda', 'Peta', 'Cek Risiko', 'Lapor', 'Berita'],
            array_map(fn ($link) => trim($link->textContent), iterator_to_array($primary)));
        $this->assertSame(1, $nav->query($prefix.'/a[5]/following-sibling::div[1]//button[@data-sn-other-trigger]')->length);
        $cards = $nav->query($prefix.'//*[@id="sn-other-panel"]//a');
        $this->assertSame(array_map(fn ($name) => route($name), [
            'informasi-banjir', 'informasi-longsor', 'statistik-kejadian', 'panduan-kesiapsiagaan',
        ]), array_map(fn ($link) => $link->getAttribute('href'), iterator_to_array($cards)));
        $links = $nav->query($prefix.'/a[@href="'.route('berita-kebencanaan').'"]');
        $this->assertSame(1, $links->length);
        $this->assertInstanceOf(DOMElement::class, $newsLink = $links->item(0));
        $this->assertSame($newsCurrent !== null, in_array('is-active', explode(' ', trim($newsLink->getAttribute('class'))), true));
        $this->assertSame($newsCurrent, $newsLink->hasAttribute('aria-current') ? $newsLink->getAttribute('aria-current') : null);

        return $nav;
    }

    private function article(string $slug, string $status, \DateTimeInterface $publishedAt): NewsArticle
    {
        return NewsArticle::create([
            'title' => 'Berita '.$slug, 'slug' => $slug, 'category' => 'Banjir',
            'summary' => 'Ringkasan sintetis', 'body' => 'Isi sintetis untuk pengujian navigasi.',
            'source_name' => 'Sumber sintetis', 'publication_status' => $status,
            'published_at' => $publishedAt,
        ]);
    }
}
