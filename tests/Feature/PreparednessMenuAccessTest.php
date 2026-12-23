<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PreparednessMenuAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_education_destinations_and_statistics_availability_are_truthful(): void
    {
        $this->get(route('informasi-banjir'))->assertOk()
            ->assertSee('aria-current="page"', false)
            ->assertSee(route('informasi-longsor'))
            ->assertSee(route('panduan-kesiapsiagaan'))
            ->assertSee(route('statistik-kejadian'))
            ->assertSee('Lihat Statistik')
            ->assertSee('Pantau jumlah kejadian, wilayah terdampak, dan perkembangan bencana di Sumatera Barat.')
            ->assertDontSee('is-planned')
            ->assertDontSee('Statistik akan tersedia setelah sumber data terverifikasi terhubung.')
            ->assertSee(asset('images/banjir.webp'))
            ->assertSee(asset('images/cuaca_ekstrem.webp'))
            ->assertDontSee('Special:FilePath')
            ->assertSee('https://commons.wikimedia.org/wiki/File:Flood_in_Katingan_Regency.jpg');
        foreach (['banjir', 'cuaca_ekstrem'] as $image) {
            $this->assertFileExists(public_path("images/$image.webp"));
        }
        $this->get(route('informasi-longsor'))->assertOk();
        $this->get(route('panduan-kesiapsiagaan'))->assertOk()->assertSee('https://sigap.padang.go.id/');
        $this->get(route('statistik-kejadian'))->assertOk()->assertSee('Data statistik belum tersedia');
    }

    public function test_report_link_retains_authentication_policy(): void
    {
        $this->get('/report')->assertRedirect();
        $this->get(route('risk-check'))->assertRedirect();
        $this->actingAs(User::factory()->create())->get('/report')->assertOk()
            ->assertSee(route('berita-kebencanaan'))->assertSee('Lihat Statistik')
            ->assertDontSee('unpkg.com/leaflet')
            ->assertSee('id="report-map" tabindex="0"', false);
        $this->get(route('admin.ai.index'))->assertForbidden();
    }
}
