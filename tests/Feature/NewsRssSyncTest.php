<?php

namespace Tests\Feature;

use App\Models\NewsArticle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class NewsRssSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_command_ingests_categorizes_deduplicates_and_serves_web_and_api_news(): void
    {
        Storage::fake('local');

        $samplePng = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAIAAAABQCAIAAAB1j0vWAAAACXBIWXMAAAsTAAALEwEAmpwYAAAA'
            .'MUlEQVR4nO3BMQEAAADCoPVPbQ0PoAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA4G4A'
            .'ZAAB9Q5I8QAAAABJRU5ErkJggg=='
        );

        $rssXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0" xmlns:media="http://search.yahoo.com/mrss/">
  <channel>
    <title>Feed Uji Kebencanaan</title>
    <item>
      <title>Banjir Bandang Melanda Kabupaten Agam Sumatera Barat, BPBD Evakuasi Warga</title>
      <link>https://sumbar.example.test/berita/banjir-bandang-agam</link>
      <description><![CDATA[Hujan deras memicu banjir bandang di Kabupaten Agam, Sumatera Barat. Tim BPBD dan relawan mengevakuasi warga terdampak ke posko aman.]]></description>
      <pubDate>Sun, 13 Dec 2026 08:00:00 +0700</pubDate>
      <enclosure url="https://img.example.test/banjir-agam.png" type="image/png" />
    </item>
    <item>
      <title>Tanah Longsor Menutup Jalur Lintas Padang Panjang Menuju Bukittinggi</title>
      <link>https://sumbar.example.test/berita/longsor-padang-panjang</link>
      <description><![CDATA[Material tanah longsor menutup sebagian badan jalan di kawasan Padang Panjang setelah hujan berintensitas tinggi sejak malam hari.]]></description>
      <pubDate>Sun, 13 Dec 2026 07:30:00 +0700</pubDate>
    </item>
    <item>
      <title>BNPB Perkuat Kesiapsiagaan Bencana Hidrometeorologi di Pesisir Selatan</title>
      <link>https://sumbar.example.test/berita/kesiapsiagaan-pesisir-selatan</link>
      <description><![CDATA[BNPB bersama pemerintah daerah mengintensifkan kesiapsiagaan bencana hidrometeorologi dan pengecekan jalur evakuasi warga.]]></description>
      <pubDate>Sun, 13 Dec 2026 06:00:00 +0700</pubDate>
    </item>
    <item>
      <title>Turnamen Sepak Bola Antar Pelajar Berlangsung Meriah di Padang</title>
      <link>https://sumbar.example.test/berita/sepak-bola-padang</link>
      <description><![CDATA[Kompetisi olahraga pelajar tingkat kota diikuti ratusan peserta.]]></description>
      <pubDate>Sun, 13 Dec 2026 05:00:00 +0700</pubDate>
    </item>
  </channel>
</rss>
XML;

        config([
            'news_sync.feeds' => [
                [
                    'id' => 'test_feed',
                    'name' => 'Antara News Sumbar',
                    'url' => 'https://sumbar.example.test/rss/terkini.xml',
                    'default_location' => 'Sumatera Barat',
                    'is_google_news' => false,
                ],
            ],
            'news_sync.fetch_og_image' => false,
        ]);

        $floodArticleHtml = <<<'HTML'
<!doctype html>
<html lang="id">
<head><title>Banjir Bandang Agam</title></head>
<body>
  <header><p>Menu navigasi yang harus diabaikan karena berada di dalam header portal berita.</p></header>
  <main>
    <div class="detail-text">
      <p>Hujan berintensitas tinggi sejak dini hari memicu banjir bandang di sejumlah nagari di Kabupaten Agam, Sumatera Barat, sehingga merendam puluhan rumah warga.</p>
      <div class="baca-juga"><p>Baca juga: Prakiraan Cuaca Sumatera Barat Hari Ini Menurut BMKG</p></div>
      <div class="ads"><p>ADVERTISEMENT Promo layanan yang seharusnya tidak ikut terekstrak ke dalam isi berita.</p></div>
      <p>ADVERTISEMENT</p>
      <p>SCROLL TO CONTINUE WITH CONTENT</p>
      <p>Singkat saja.</p>
      <p>Tim gabungan BPBD Kabupaten Agam bersama Basarnas dan relawan mengevakuasi warga terdampak ke posko pengungsian aman serta menyalurkan bantuan logistik dasar.</p>
      <p>Baca juga: Daftar Posko Pengungsian Sementara di Wilayah Sumatera Barat</p>
      <p>Pemerintah daerah mengimbau masyarakat yang tinggal di bantaran sungai tetap waspada terhadap potensi hujan susulan hingga malam hari.</p>
      <script>(adsbygoogle = window.adsbygoogle || []).push({});</script>
      <aside><p>Berita terkait di sidebar yang tidak boleh masuk ke dalam paragraf utama artikel.</p></aside>
    </div>
  </main>
  <footer><p>Copyright © 2026 Portal Berita Contoh. All rights reserved.</p></footer>
</body>
</html>
HTML;

        $landslideArticleHtml = <<<'HTML'
<!doctype html>
<html lang="id">
<body>
  <article>
    <div class="post-content">
      <p>Material tanah longsor menutup sebagian badan jalan lintas Padang Panjang menuju Bukittinggi setelah hujan deras mengguyur kawasan lembah sejak malam.</p>
      <p>Lihat Juga: Video Evakuasi Kendaraan Terjebak Material Longsor di Jalur Lintas</p>
      <p>Petugas Dinas Pekerjaan Umum bersama BPBD mengerahkan dua unit alat berat untuk mempercepat pembersihan timbunan tanah dan batang pohon dari jalur utama.</p>
      <p>Pewarta: Redaksi Daerah Editor: Tim Berita Copyright © ANTARA 2026</p>
    </div>
  </article>
</body>
</html>
HTML;

        $prepArticleHtml = <<<'HTML'
<!doctype html>
<html lang="id">
<body>
  <div id="detail-desc" class="detail-desc">
    BNPB bersama pemerintah daerah mengintensifkan kesiapsiagaan bencana hidrometeorologi di Kabupaten Pesisir Selatan menjelang puncak musim hujan.<br><br>
    Baca juga: Peta Rawan Banjir Sumatera Barat Diperbarui<br><br>
    Langkah tersebut mencakup pengecekan jalur evakuasi, kesiapan sirine peringatan dini, serta koordinasi posko tanggap darurat di tingkat nagari.
  </div>
</body>
</html>
HTML;

        Http::fake([
            'https://sumbar.example.test/rss/terkini.xml' => Http::response($rssXml, 200, ['Content-Type' => 'application/rss+xml']),
            'https://sumbar.example.test/berita/banjir-bandang-agam' => Http::response($floodArticleHtml, 200, ['Content-Type' => 'text/html; charset=UTF-8']),
            'https://sumbar.example.test/berita/longsor-padang-panjang' => Http::response($landslideArticleHtml, 200, ['Content-Type' => 'text/html; charset=UTF-8']),
            'https://sumbar.example.test/berita/kesiapsiagaan-pesisir-selatan' => Http::response($prepArticleHtml, 200, ['Content-Type' => 'text/html; charset=UTF-8']),
            'https://img.example.test/banjir-agam.png' => Http::response($samplePng, 200, ['Content-Type' => 'image/png']),
        ]);

        $this->artisan('siaganow:sync-news')->assertSuccessful();

        $this->assertDatabaseCount('news_articles', 3);

        $flood = NewsArticle::where('category', 'Banjir')->firstOrFail();
        $landslide = NewsArticle::where('category', 'Tanah Longsor')->firstOrFail();
        $prep = NewsArticle::where('category', 'Kesiapsiagaan')->firstOrFail();

        $this->assertSame('Kabupaten Agam, Sumatera Barat', $flood->location);
        $this->assertSame('Kota Padang Panjang, Sumatera Barat', $landslide->location);
        $this->assertSame('Kabupaten Pesisir Selatan, Sumatera Barat', $prep->location);
        $this->assertNotNull($flood->image_path);
        $this->assertNotNull($landslide->image_path);
        $this->assertNotNull($prep->image_path);

        // Full multi-paragraph extraction checks (clean paragraphs, no noise/boilerplate).
        $floodParagraphs = explode("\n\n", $flood->body);
        $this->assertCount(3, $floodParagraphs);
        $this->assertStringContainsString('Hujan berintensitas tinggi sejak dini hari memicu banjir bandang', $flood->body);
        $this->assertStringContainsString('Tim gabungan BPBD Kabupaten Agam bersama Basarnas', $flood->body);
        $this->assertStringContainsString('Pemerintah daerah mengimbau masyarakat', $flood->body);
        $this->assertStringNotContainsString('Baca juga:', $flood->body);
        $this->assertStringNotContainsString('ADVERTISEMENT', $flood->body);
        $this->assertStringNotContainsString('SCROLL TO CONTINUE', $flood->body);
        $this->assertStringNotContainsString('adsbygoogle', $flood->body);
        $this->assertStringNotContainsString('Informasi ini terhimpun otomatis', $flood->body);
        $this->assertStringNotContainsString('SiagaNow menampilkan ringkasan berita', $flood->body);

        $this->assertCount(2, explode("\n\n", $landslide->body));
        $this->assertStringNotContainsString('Lihat Juga:', $landslide->body);
        $this->assertStringNotContainsString('Copyright ©', $landslide->body);

        $this->assertCount(2, explode("\n\n", $prep->body));
        $this->assertStringContainsString('pengecekan jalur evakuasi', $prep->body);
        $this->assertStringNotContainsString('Baca juga:', $prep->body);

        Storage::disk('local')->assertExists($flood->image_path);
        Storage::disk('local')->assertExists($landslide->image_path);
        Storage::disk('local')->assertExists($prep->image_path);

        // Re-running must deduplicate without creating duplicates.
        $this->artisan('siaganow:sync-news')->assertSuccessful();
        $this->assertDatabaseCount('news_articles', 3);

        // API must return Android-compatible schema including excerpt, content, body, category, image_url.
        $apiResponse = $this->getJson('http://10.0.2.2:18712/api/news')
            ->assertOk()
            ->assertJsonPath('data_type', 'database')
            ->assertJsonCount(3, 'data');

        $first = $apiResponse->json('data.0');
        $this->assertSame($flood->title, $first['title']);
        $this->assertSame($flood->summary, $first['excerpt']);
        $this->assertSame($flood->body, $first['content']);
        $this->assertSame($flood->body, $first['body']);
        $this->assertSame('Banjir', $first['category']);
        $this->assertSame('Kabupaten Agam, Sumatera Barat', $first['location']);
        $this->assertStringStartsWith('http://10.0.2.2:18712/media/berita/', $first['image_url']);

        // Media endpoint must stream the image cleanly.
        $this->get(route('news.media', $flood))->assertOk();
        $this->get(route('news.media', $landslide))->assertOk();

        // Category filter on Semua Berita works.
        $this->get(route('berita-kebencanaan', ['kategori' => 'tanah-longsor']))
            ->assertOk()
            ->assertSee($landslide->title);

        // Detail Berita renders sidebar sections and extracted article paragraphs.
        $this->get(route('news.show', $flood->slug))
            ->assertOk()
            ->assertSee('Tim gabungan BPBD Kabupaten Agam bersama Basarnas')
            ->assertSee('Berita Terbaru')
            ->assertSee('Berita Sejenis')
            ->assertSee('Berita Lainnya');
    }

    public function test_sync_replaces_existing_boilerplate_body_and_falls_back_gracefully(): void
    {
        Storage::fake('local');

        $existing = NewsArticle::create([
            'title' => 'Banjir Merendam Permukiman Warga di Padang Pariaman',
            'slug' => 'banjir-merendam-permukiman-padang-pariaman',
            'category' => 'Banjir',
            'location' => 'Kabupaten Padang Pariaman, Sumatera Barat',
            'summary' => 'Ringkasan lama singkat.',
            'body' => "Ringkasan lama singkat.\n\nInformasi ini terhimpun otomatis ke katalog Berita Kebencanaan SiagaNow pada kategori Banjir.\n\nSiagaNow menampilkan ringkasan berita dari sumber publikasi eksternal.",
            'source_name' => 'Antara News Sumbar',
            'source_url' => 'https://portal.example.test/berita/banjir-padang-pariaman',
            'is_simulation' => false,
            'publication_status' => 'published',
            'published_at' => now()->subHour(),
        ]);

        $rssXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0" xmlns:content="http://purl.org/rss/1.0/modules/content/">
  <channel>
    <title>Feed Uji Pembaruan</title>
    <item>
      <title>Banjir Merendam Permukiman Warga di Padang Pariaman</title>
      <link>https://portal.example.test/berita/banjir-padang-pariaman</link>
      <description><![CDATA[Hujan deras menyebabkan sungai meluap dan merendam permukiman warga di Padang Pariaman.]]></description>
      <pubDate>Sun, 13 Dec 2026 09:00:00 +0700</pubDate>
    </item>
    <item>
      <title>Banjir Kiriman Rendam Sejumlah Ruas Jalan Utama di Bekasi</title>
      <link>https://portal.example.test/berita/banjir-bekasi-blocked</link>
      <description><![CDATA[Banjir kiriman merendam ruas jalan utama di Bekasi sejak pagi hari sehingga lalu lintas dialihkan.]]></description>
      <content:encoded><![CDATA[<p>Banjir kiriman dari wilayah hulu merendam sejumlah ruas jalan utama di Bekasi sejak pagi hari dengan ketinggian air bervariasi.</p><p>Petugas BPBD Kota Bekasi menyiagakan pompa air serta personel di titik genangan untuk membantu mobilitas warga.</p>]]></content:encoded>
      <pubDate>Sun, 13 Dec 2026 08:30:00 +0700</pubDate>
    </item>
    <item>
      <title>Tanah Longsor Terjadi di Kawasan Perbukitan Solok Selatan</title>
      <link>https://portal.example.test/berita/longsor-solok-tipis</link>
      <description><![CDATA[Hujan deras memicu tanah longsor kecil di kawasan perbukitan Solok Selatan dan BPBD telah memasang rambu peringatan.]]></description>
      <pubDate>Sun, 13 Dec 2026 08:15:00 +0700</pubDate>
    </item>
  </channel>
</rss>
XML;

        $fullHtml = <<<'HTML'
<!doctype html>
<html lang="id">
<body>
  <main>
    <div class="read__content">
      <p>Hujan deras berdurasi lama menyebabkan sungai di Kabupaten Padang Pariaman meluap dan merendam ratusan rumah warga pada Minggu pagi.</p>
      <p>BPBD Padang Pariaman langsung menurunkan perahu karet untuk mengevakuasi kelompok rentan menuju posko darurat terdekat.</p>
      <p>Warga diimbau memutus aliran listrik di rumah terdampak dan terus memantau peringatan dini cuaca resmi BMKG.</p>
    </div>
  </main>
</body>
</html>
HTML;

        $thinHtml = <<<'HTML'
<!doctype html>
<html lang="id">
<body>
  <article>
    <p>Hanya satu paragraf cukup panjang yang tersedia pada halaman sumber berita sehingga harus kembali ke ringkasan RSS.</p>
  </article>
</body>
</html>
HTML;

        config([
            'news_sync.feeds' => [
                [
                    'id' => 'update_feed',
                    'name' => 'Portal Uji',
                    'url' => 'https://portal.example.test/rss.xml',
                    'default_location' => 'Indonesia',
                    'is_google_news' => false,
                ],
            ],
            'news_sync.fetch_og_image' => false,
        ]);

        Http::fake([
            'https://portal.example.test/rss.xml' => Http::response($rssXml, 200, ['Content-Type' => 'application/rss+xml']),
            'https://portal.example.test/berita/banjir-padang-pariaman' => Http::response($fullHtml, 200, ['Content-Type' => 'text/html; charset=UTF-8']),
            'https://portal.example.test/berita/banjir-bekasi-blocked' => Http::response('Forbidden', 403),
            'https://portal.example.test/berita/longsor-solok-tipis' => Http::response($thinHtml, 200, ['Content-Type' => 'text/html; charset=UTF-8']),
        ]);

        $this->artisan('siaganow:sync-news')->assertSuccessful();

        $this->assertDatabaseCount('news_articles', 3);

        // Existing article must be updated in-place with full extracted paragraphs and zero old boilerplate.
        $refreshed = $existing->fresh();
        $this->assertSame($existing->id, $refreshed->id);
        $this->assertCount(3, explode("\n\n", $refreshed->body));
        $this->assertStringContainsString('BPBD Padang Pariaman langsung menurunkan perahu karet', $refreshed->body);
        $this->assertStringNotContainsString('Informasi ini terhimpun otomatis', $refreshed->body);

        // A transient HTTP 403 on a later re-sync must preserve already-extracted rich paragraphs instead of downgrading.
        Http::fake([
            'https://portal.example.test/rss.xml' => Http::response($rssXml, 200, ['Content-Type' => 'application/rss+xml']),
            'https://portal.example.test/berita/banjir-padang-pariaman' => Http::response('Too Many Requests', 429),
            'https://portal.example.test/berita/banjir-bekasi-blocked' => Http::response('Forbidden', 403),
            'https://portal.example.test/berita/longsor-solok-tipis' => Http::response($thinHtml, 200, ['Content-Type' => 'text/html; charset=UTF-8']),
        ]);
        $this->artisan('siaganow:sync-news')->assertSuccessful();
        $this->assertSame($refreshed->body, $existing->fresh()->body);

        // Blocked 403 article falls back cleanly to <content:encoded> paragraphs.
        $blocked = NewsArticle::where('source_url', 'https://portal.example.test/berita/banjir-bekasi-blocked')->firstOrFail();
        $this->assertCount(2, explode("\n\n", $blocked->body));
        $this->assertStringContainsString('Petugas BPBD Kota Bekasi menyiagakan pompa air', $blocked->body);

        // Thin (< 2 paragraphs) article falls back cleanly to RSS <description>.
        $thin = NewsArticle::where('source_url', 'https://portal.example.test/berita/longsor-solok-tipis')->firstOrFail();
        $this->assertSame(
            'Hujan deras memicu tanah longsor kecil di kawasan perbukitan Solok Selatan dan BPBD telah memasang rambu peringatan.',
            $thin->body,
        );
    }
}
