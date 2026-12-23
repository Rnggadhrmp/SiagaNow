<main id="home-dashboard" class="dashboard-page" aria-label="Dashboard informasi SiagaNow">
    @php
        $region = isset($training) ? $training['regions'][$training['district']] : null;
        $alert = $region['alert'] ?? null;
        $homeShelters = $featuredShelters->isNotEmpty()
            ? $featuredShelters
            : ($demoMode ? collect($training['shelters'] ?? config('siaganow.demo_shelters', [])) : collect());
    @endphp

    @php
        $soilPct = isset($region['soil']) && is_numeric($region['soil'])
            ? max(0, min(100, (int) round($region['soil'])))
            : null;
        $soilCircumference = 251.33;
        $soilDashOffset = $soilPct !== null
            ? round($soilCircumference * (1 - ($soilPct / 100)), 2)
            : $soilCircumference;
        $soilCategory = match (true) {
            $soilPct === null => 'Belum tersedia',
            $soilPct >= 75 => 'Sangat lembap',
            $soilPct >= 55 => 'Lembap',
            $soilPct >= 30 => 'Normal',
            default => 'Kering',
        };
        $affectedProvincesCount = $demoStatistics['provinces'] ?? null;
        $affectedDistrictsCount = $demoStatistics['districts'] ?? null;
        $affectedCitiesCount = isset($training)
            ? ((int) ($demoStatistics['events'] ?? 0) > 0 ? 1 : 0)
            : null;
        $showCoverage = isset($training)
            && ($demoStatistics['province'] ?? null) === 'Sumatera Barat'
            && $affectedProvincesCount === 1
            && $affectedCitiesCount > 0;
        $affectedCityName = null;
        if (isset($training) && preg_match('/(?:Kota|Kabupaten)\s+[^·]+/i', (string) ($demoStatistics['source'] ?? ''), $cityMatch)) {
            $affectedCityName = trim($cityMatch[0]);
        }
    @endphp

    <section class="dash-overview" data-reveal data-reveal-delay="0" aria-labelledby="dashboard-title">
        <div class="dash-overview-copy">
            <span class="dash-overview-eyebrow">
                <span class="sn-sonar-dot sn-sonar-dot--emerald" aria-hidden="true"></span>
                Kesiapsiagaan Bencana · Sumatera Barat
            </span>
            <h1 id="dashboard-title">Siap menghadapi banjir dan longsor</h1>
            <p class="dash-overview-intro">Pantau kondisi cuaca, peringatan dini, dan titik evakuasi terverifikasi untuk keselamatan bersama.</p>
        </div>
        <div class="dash-overview-actions">
            <a class="sn-button sn-button--primary" href="{{ route('maps') }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6.5 9 3.5l6 3 6-3v14l-6 3-6-3-6 3v-14Z"/><path d="M9 3.5v14"/><path d="M15 6.5v14"/></svg>
                Buka peta evakuasi
            </a>
            <a class="sn-button sn-button--ghost" href="{{ route('report') }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 21V4.5"/><path d="M5 5.5c3.5-1.6 6.5 1.6 10 0 1.4-.65 2.7-.85 4-.45v9.8c-1.3-.4-2.6-.2-4 .45-3.5 1.6-6.5-1.6-10 0"/></svg>
                Lapor kejadian
            </a>
        </div>
    </section>

    <div class="dashboard-columns">
        <section class="dashboard-primary" aria-label="Informasi utama kesiapsiagaan">
            @include('partials.regional-weather')

            <article class="dash-alert bento-card" aria-labelledby="alert-title">
                <span class="dash-alert-mark dash-icon-well dash-icon-well--warning" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                        <path d="M12 3 4.5 6.25v5.25c0 4.85 3.2 8.95 7.5 10.5 4.3-1.55 7.5-5.65 7.5-10.5V6.25L12 3Z" fill="currentColor" fill-opacity="0.16"/>
                        <path d="M12 8.25v4.25"/>
                        <path d="M12 15.75h.01"/>
                    </svg>
                </span>
                <div class="dash-alert-copy">
                    <p class="dash-kicker"><span class="sn-sonar-dot sn-sonar-dot--amber" aria-hidden="true"></span>{{ $alert['source'] ?? 'Peringatan dini' }}</p>
                    <h2 id="alert-title">{{ $alert['title'] ?? 'Status peringatan belum diperiksa' }}</h2>
                    <p>{{ $alert ? $alert['status'].' · '.$alert['district'].' · '.$alert['body'] : 'Periksa kanal resmi BMKG dan BPBD sebelum mengambil keputusan.' }}</p>
                </div>
                <a class="dash-source-link" href="https://www.bmkg.go.id/alerts/nowcast/id" target="_blank" rel="noopener noreferrer">Periksa BMKG <span aria-hidden="true">↗</span></a>
            </article>

            <div class="dash-mid-pair" aria-label="Pemantauan tanah dan statistik kejadian bencana">
                <article class="dash-soil bento-card" data-reveal data-reveal-delay="135" aria-labelledby="soil-title">
                    <div class="dash-soil-head">
                        <span class="dash-soil-mark dash-icon-well dash-icon-well--emerald" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                                <path d="M12 3.25c-2.6 3.15-4.75 5.55-4.75 7.75a4.75 4.75 0 0 0 9.5 0c0-2.2-2.15-4.6-4.75-7.75Z" fill="currentColor" fill-opacity="0.18"/>
                                <path d="M3.5 18.25h17"/>
                                <path d="M6.5 21h11"/>
                            </svg>
                        </span>
                        <div class="dash-soil-copy">
                            <h2 id="soil-title">Kelembapan Tanah</h2>
                            <span class="dash-soil-sub">{{ $soilCategory }}</span>
                        </div>
                    </div>

                    <div class="dash-soil-body">
                        <div class="dash-soil-ring" role="img" aria-label="{{ $soilPct !== null ? 'Kelembapan tanah '.$soilPct.' persen ('.$soilCategory.')' : 'Data kelembapan tanah belum tersedia' }}">
                            <svg viewBox="0 0 100 100" aria-hidden="true" focusable="false">
                                <circle class="dash-soil-ring-track" cx="50" cy="50" r="40" fill="none" stroke-width="8"/>
                                @if ($soilPct !== null)
                                    <circle
                                        class="dash-soil-ring-progress"
                                        @if(isset($training)) data-scenario-ring @endif
                                        cx="50"
                                        cy="50"
                                        r="40"
                                        fill="none"
                                        stroke-width="8"
                                        stroke-linecap="round"
                                        stroke-dasharray="{{ $soilCircumference }}"
                                        stroke-dashoffset="{{ $soilDashOffset }}"
                                        transform="rotate(-90 50 50)"
                                    />
                                @else
                                    <circle
                                        class="dash-soil-ring-empty"
                                        cx="50"
                                        cy="50"
                                        r="40"
                                        fill="none"
                                        stroke-width="8"
                                        stroke-dasharray="6 6"
                                    />
                                @endif
                            </svg>
                            <span class="dash-soil-ring-value">{{ $soilPct !== null ? $soilPct.'%' : '—' }}</span>
                        </div>
                        <div class="dash-soil-meta">
                            @if ($region)
                                <p class="dash-soil-site">{{ $region['site'] }}</p>
                                <p class="dash-soil-desc">Muka air {{ isset($region['water']) ? $region['water'].' cm' : 'belum tersedia' }}</p>
                            @else
                                <p class="dash-soil-site">Belum tersedia</p>
                                <p class="dash-soil-desc">Belum ada sensor tanah terverifikasi untuk wilayah ini.</p>
                            @endif
                        </div>
                    </div>

                    @if ($region)
                        <span class="dash-status-label">{{ $training['source'] }} · {{ \Carbon\Carbon::parse($region['updated_at'])->format('H:i') }} WIB</span>
                    @else
                        <span class="dash-status-label">Data belum tersedia</span>
                    @endif
                </article>

                <article class="dash-sim-stats dash-unified-stats bento-card" data-reveal data-reveal-delay="170" aria-labelledby="sim-stats-title">
                    <div class="dash-sim-stats-head">
                        <span class="dash-stat-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M3 12h4l2.5-7 5 14 2.5-7h4"/></svg></span>
                        <div class="dash-sim-stats-copy">
                            <h2 id="sim-stats-title">Statistik Kejadian &amp; Bencana</h2>
                            <span class="dash-status-label">{{ isset($training) ? $demoStatistics['period_days'].' hari terakhir' : ($demoMode ? 'Data simulasi' : 'Belum tersedia') }}</span>
                        </div>
                    </div>
                    <div class="dash-sim-metrics">
                        <div class="dash-sim-metric">
                            <p class="dash-stat-value">
                                @if ($demoMode && is_numeric($demoStatistics['events'] ?? null))
                                    <span data-countup data-countup-target="{{ (int) $demoStatistics['events'] }}" data-countup-format="id">{{ number_format($demoStatistics['events'] ?? 0, 0, ',', '.') }}</span>
                                @else
                                    —
                                @endif
                            </p>
                            <span class="dash-sim-metric-label">Kejadian</span>
                        </div>
                        <div class="dash-sim-metric">
                            <p class="dash-stat-value">
                                @if ($demoMode && is_numeric($demoStatistics['affected_people'] ?? null))
                                    <span data-countup data-countup-target="{{ (int) $demoStatistics['affected_people'] }}" data-countup-format="id">{{ number_format($demoStatistics['affected_people'] ?? 0, 0, ',', '.') }}</span>
                                @else
                                    —
                                @endif
                            </p>
                            <span class="dash-sim-metric-label">Terdampak</span>
                        </div>
                    </div>
                    <div class="dash-unified-breakdown">
                        @isset($training)
                            <div class="dash-breakdown-chips" aria-label="Rincian bencana alam">
                                <span><strong>{{ $demoStatistics['by_type']['Banjir'] }}</strong> Banjir</span>
                                <span><strong>{{ $demoStatistics['by_type']['Longsor'] }}</strong> Longsor</span>
                                <span><strong>{{ $demoStatistics['districts'] }}</strong> Kecamatan</span>
                            </div>
                            <div class="dash-unified-footer">
                                <p class="dash-stat-note">{{ $training['source'] }}</p>
                                <a class="dash-unified-link" href="{{ route('statistik-kejadian') }}">Lihat kejadian</a>
                            </div>
                        @else
                            <div class="dash-unified-footer">
                                <p class="dash-stat-note">{{ $demoMode ? 'Contoh perhitungan · rincian terverifikasi belum tersedia.' : 'Rincian kejadian terverifikasi belum tersedia.' }}</p>
                                <a class="dash-unified-link" href="https://data.bnpb.go.id/dataset/data-bencana-indonesia" target="_blank" rel="noopener noreferrer">Sumber BNPB <span aria-hidden="true">↗</span></a>
                            </div>
                        @endisset
                    </div>
                </article>
            </div>

            <article class="dash-bottom-provinces dash-provinces-left bento-card" data-reveal data-reveal-delay="220" aria-labelledby="provinces-title">
                <div class="dash-provinces-copy">
                    <span class="dash-provinces-eyebrow">Cakupan Wilayah Terdampak</span>
                    <h2 id="provinces-title">Jumlah Provinsi Terdampak</h2>
                    <dl class="dash-region-grid">
                        <div class="dash-region-item">
                            <dd class="dash-provinces-metric">{{ $affectedProvincesCount !== null ? $affectedProvincesCount : '—' }}</dd>
                            <dt>Provinsi terdampak</dt>
                        </div>
                        <div class="dash-region-item">
                            <dd class="dash-provinces-metric">{{ $affectedCitiesCount !== null ? $affectedCitiesCount : '—' }}</dd>
                            <dt>Kabupaten/kota terdampak</dt>
                        </div>
                        <div class="dash-region-item">
                            <dd class="dash-provinces-metric">{{ $affectedDistrictsCount !== null ? $affectedDistrictsCount : '—' }}</dd>
                            <dt>Kecamatan terdampak</dt>
                        </div>
                    </dl>
                    <small>{{ ! empty($demoStatistics['province']) ? ($affectedCityName ? $demoStatistics['province'].' · '.$affectedCityName : $demoStatistics['province']) : 'Belum ada rekap wilayah terverifikasi.' }}</small>
                </div>
                <div class="dash-map-stage">
                    <img src="{{ asset('images/dashboard-indonesia-map-soft.png') }}" width="308" height="138"
                         decoding="async" alt="Peta kepulauan Indonesia">
                    @if ($showCoverage)
                        {{-- Point on the existing illustration, not an administrative boundary. --}}
                        <button type="button" class="dash-map-highlight" data-coverage
                                aria-label="Sumatera Barat · rincian skenario" aria-expanded="false"
                                aria-controls="coverage-details" aria-describedby="coverage-details">
                            <span class="dash-map-pulse" aria-hidden="true"></span>
                            <span class="dash-map-dot" aria-hidden="true"></span>
                            <span class="dash-map-tag">{{ $demoStatistics['province'] }}</span>
                        </button>
                        <div class="dash-coverage-details" id="coverage-details" role="tooltip">
                            <strong>{{ $affectedCityName ?? $demoStatistics['province'] }}</strong>
                            <span>Skenario · {{ $demoStatistics['period_days'] }} hari</span>
                            <span>{{ number_format($demoStatistics['events'], 0, ',', '.') }} kejadian · {{ $affectedDistrictsCount ?? '—' }} kecamatan</span>
                            <span>{{ number_format($demoStatistics['affected_people'], 0, ',', '.') }} terdampak*</span>
                            <small>*Dihitung per kejadian</small>
                        </div>
                    @endif
                </div>
            </article>
        </section>

        <aside class="dashboard-aside" aria-label="Informasi terbaru dan layanan">
            @php
                $stories = $training['articles'] ?? [];
                $story = $stories[0] ?? null;
            @endphp
            <section class="dash-latest" aria-labelledby="latest-title">
                <article class="dash-news-card bento-card" data-reveal data-reveal-delay="75">
                    <div class="dash-news-photo">
                        <img src="{{ asset('images/figma-dashboard-news.jpeg') }}" alt="Ilustrasi rumah setelah banjir">
                        <span class="dash-news-label" id="latest-title">Informasi Terbaru</span>
                        <div class="dash-news-overlay">
                            <h2>{{ $story ? 'Kabar Warga' : 'Berita Kebencanaan' }}</h2>
                            <span class="dash-photo-note">{{ $story ? 'Cerita fiksi · Foto ilustrasi' : 'Foto ilustrasi' }}</span>
                        </div>
                    </div>
                    <div class="dash-latest-copy">
                        @if ($story)
                            <p aria-live="polite"><strong id="story-title">{{ $story['title'] }}</strong> <span id="story-summary">{{ $story['summary'] }}</span></p>
                            <div class="dash-news-links">
                                <a id="story-link" class="dash-news-link-primary" href="{{ route('news.show', $story['slug']) }}">Baca cerita <span aria-hidden="true">→</span></a>
                                <a id="story-next" class="dash-news-link-next" href="{{ route('news.show', $stories[1]['slug'] ?? $story['slug']) }}">Cerita berikutnya <span aria-hidden="true">›</span></a>
                            </div>
                            <script>
                                (() => {
                                    const stories = @js(collect($stories)->map(fn ($row) => ['title' => $row['title'], 'summary' => $row['summary'], 'url' => route('news.show', $row['slug'])]));
                                    let index = 0;
                                    document.getElementById('story-next').addEventListener('click', event => {
                                        event.preventDefault();
                                        index = (index + 1) % stories.length;
                                        const story = stories[index];
                                        document.getElementById('story-title').textContent = story.title;
                                        const summary = document.getElementById('story-summary');
                                        summary.textContent = story.summary;
                                        window.snMotion?.play(summary.parentElement, [
                                            {opacity: .68, translate: '0 5px'}, {opacity: 1, translate: 'none'}
                                        ]);
                                        document.getElementById('story-link').href = story.url;
                                    });
                                })();
                            </script>
                        @else
                        <p>Temukan arsip berita di menu Berita Kebencanaan. Untuk pembaruan resmi, kunjungi kanal BPBD atau BNPB.</p>
                        <div class="dash-news-links">
                            <a href="https://bpbd.sumbarprov.go.id/publikasi/berita" target="_blank" rel="noopener noreferrer">BPBD Sumatera Barat <span aria-hidden="true">↗</span></a>
                            <a href="https://bnpb.go.id/berita" target="_blank" rel="noopener noreferrer">BNPB <span aria-hidden="true">↗</span></a>
                        </div>
                        @endif
                    </div>
                </article>

                <div class="dash-notice-state bento-card" data-reveal data-reveal-delay="135">
                    <div><span class="dash-notice-mark dash-icon-well dash-icon-well--emerald" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M18 8.5a6 6 0 0 0-12 0c0 6-2.5 7.75-2.5 7.75h17S18 14.5 18 8.5Z" fill="currentColor" fill-opacity="0.16"/><path d="M10 20a2 2 0 0 0 4 0"/></svg></span><div><h3>Riwayat Peringatan</h3><p>{{ isset($training['notifications'][0]) ? $training['source'].' · '.$training['notifications'][0]['title'] : 'Lihat peringatan banjir dan status baca dari akun Anda.' }}</p></div></div>
                    @auth<a href="{{ route('notifications.index') }}">Lihat notifikasi <span aria-hidden="true">›</span></a>@else<a href="{{ route('login') }}">Masuk untuk melihat <span aria-hidden="true">›</span></a>@endauth
                </div>
            </section>

            <section class="dash-shelters bento-card" data-reveal data-reveal-delay="195" aria-labelledby="shelter-title">
                <div class="dash-shelter-heading">
                    <span class="dash-shelter-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M3 10.5 12 3.5l9 7"/><path d="M5 9.5V20h14V9.5"/><path d="M9.5 20v-6.5h5V20"/></svg></span>
                    <div><h2 id="shelter-title">Info Shelter</h2><p>{{ ($featuredShelters->isNotEmpty() ? 'Lokasi terverifikasi' : ($region ? 'Skenario SiagaNow' : ($demoMode ? 'Skenario SiagaNow' : 'Belum ada lokasi terverifikasi'))) }}</p></div>
                </div>
                @if ($homeShelters->isNotEmpty())
                    <ul class="dash-shelter-list">
                        @foreach ($homeShelters->take(3) as $shelter)
                            @php
                                $shelterIsSimulated = (bool) data_get($shelter, 'is_simulated', false);
                                $shelterAddress = data_get($shelter, 'address');
                                $shelterName = (string) data_get($shelter, 'name', 'Shelter');
                                $shelterImagePath = data_get($shelter, 'image_path');
                                if (!$shelterImagePath && $shelterIsSimulated) {
                                    $lowerName = mb_strtolower($shelterName);
                                    $shelterImagePath = str_contains($lowerName, 'beta') || str_contains($lowerName, 'utara')
                                        ? 'images/shelters/shelter-beta.jpg'
                                        : (str_contains($lowerName, 'gamma') || str_contains($lowerName, 'pauh')
                                            ? 'images/shelters/shelter-gamma.jpg'
                                            : 'images/shelters/shelter-alfa.jpg');
                                }
                            @endphp
                            <li>
                                @if ($shelterImagePath)
                                    <img class="dash-shelter-thumb" src="{{ asset($shelterImagePath) }}" alt="" width="48" height="36" loading="lazy" decoding="async">
                                @endif
                                <span><strong>{{ $shelterName }}</strong><small>{{ $shelterIsSimulated ? (isset($training) ? $shelterAddress.' · '.data_get($shelter, 'available').' tempat tersedia' : 'Informasi wilayah') : ($shelterAddress ?: 'Alamat belum dicatat') }}</small></span>
                                <span class="dash-pin" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M19.5 10.25c0 5.25-7.5 11.25-7.5 11.25s-7.5-6-7.5-11.25a7.5 7.5 0 1 1 15 0Z"/><circle cx="12" cy="10.25" r="2.5"/></svg></span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="dash-shelter-empty">Daftar shelter akan ditampilkan setelah koordinat dan sumbernya diverifikasi.</p>
                @endif
                <a class="dash-shelter-action" href="{{ route('maps') }}">Selengkapnya</a>
            </section>
        </aside>
    </div>

    <section class="dashboard-bottom dashboard-bottom--cta" aria-label="Aksi pelaporan bencana">
        <article class="dash-bottom-cta bento-card" data-reveal data-reveal-delay="260">
            <div class="dash-bottom-cta-left">
                <div class="dash-cta-illustration" aria-hidden="true">
                    <svg viewBox="0 0 84 72" fill="none" focusable="false">
                        <rect x="6" y="10" width="54" height="54" rx="14" fill="currentColor" fill-opacity="0.11"/>
                        <rect x="18" y="18" width="32" height="38" rx="6" fill="currentColor" fill-opacity="0.16"/>
                        <path d="M25 28h18M25 35h14M25 42h10" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
                        <circle cx="58" cy="24" r="14" fill="currentColor" fill-opacity="0.22"/>
                        <path d="M58 17.5a5.2 5.2 0 0 0-5.2 5.2c0 3.7 5.2 8.8 5.2 8.8s5.2-5.1 5.2-8.8a5.2 5.2 0 0 0-5.2-5.2Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                        <circle cx="58" cy="22.7" r="1.7" fill="currentColor"/>
                        <path d="M12 58c8-3.5 16 3.5 24 0s16 3.5 24 0" stroke="currentColor" stroke-opacity="0.34" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </div>
                <div class="dash-bottom-cta-copy">
                    <span class="dash-cta-eyebrow">Partisipasi Warga</span>
                    <h2>Buat Laporan Bencana</h2>
                    <p>Laporkan kejadian banjir atau tanah longsor di sekitar Anda untuk membantu proses verifikasi petugas.</p>
                </div>
            </div>
            <a class="dash-bottom-cta-btn" href="{{ route('report') }}">Buat laporan sekarang <span aria-hidden="true">→</span></a>
        </article>
    </section>
</main>
