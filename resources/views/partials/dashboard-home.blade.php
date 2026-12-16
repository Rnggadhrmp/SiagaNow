<main id="home-dashboard" class="dashboard-page" aria-label="Dashboard informasi SiagaNow">
    @php
        $region = isset($training) ? $training['regions'][$training['district']] : null;
        $alert = $region['alert'] ?? null;
        $scenarioWeather = $region && ($weatherForecast['data_type'] ?? null) !== 'actual';
        if ($scenarioWeather) {
            $weatherForecast = $region['weather'] + ['current' => $region['weather']];
        }
        $homeShelters = $featuredShelters->isNotEmpty()
            ? $featuredShelters
            : ($demoMode ? collect($training['shelters'] ?? config('siaganow.demo_shelters', [])) : collect());
        $forecastCurrent = $weatherForecast['current'] ?? null;
        $weatherIsActual = ($weatherForecast['data_type'] ?? 'unavailable') === 'actual';
        $weatherIsSimulated = ($weatherForecast['data_type'] ?? 'unavailable') === 'simulation';
        $weatherConditionRaw = strtolower((string) ($forecastCurrent['condition'] ?? ''));
        $weatherIconType = match (true) {
            str_contains($weatherConditionRaw, 'petir') || str_contains($weatherConditionRaw, 'badai') || str_contains($weatherConditionRaw, 'storm') => 'storm',
            str_contains($weatherConditionRaw, 'hujan') || str_contains($weatherConditionRaw, 'gerimis') || str_contains($weatherConditionRaw, 'rain') => 'rain',
            str_contains($weatherConditionRaw, 'cerah') && ! str_contains($weatherConditionRaw, 'berawan') => 'clear',
            default => 'partly-cloudy',
        };
        $weatherUpdatedLabel = 'waktu tidak tersedia';
        if (! empty($weatherForecast['updated_at'])) {
            try {
                $updatedCarbon = \Illuminate\Support\Carbon::parse($weatherForecast['updated_at'])->setTimezone('Asia/Jakarta');
                $idMonths = [
                    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
                    5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
                    9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
                ];
                $weatherUpdatedLabel = $updatedCarbon->day
                    . ' ' . ($idMonths[$updatedCarbon->month] ?? $updatedCarbon->format('M'))
                    . ' ' . $updatedCarbon->year
                    . ' · ' . $updatedCarbon->format('H:i') . ' WIB';
            } catch (\Throwable) {
                $weatherUpdatedLabel = (string) $weatherForecast['updated_at'];
            }
        }
    @endphp

    <section class="dash-overview bento-card" data-reveal data-reveal-delay="0" aria-labelledby="dashboard-title">
        <div class="dash-overview-copy">
            <span class="dash-overview-eyebrow">
                <span class="sn-sonar-dot sn-sonar-dot--emerald" aria-hidden="true"></span>
                Kesiapsiagaan Bencana · Sumatera Barat
            </span>
            <h1 id="dashboard-title">Siap menghadapi banjir dan longsor</h1>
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
            <article class="dash-weather bento-card" data-reveal data-reveal-delay="45" aria-labelledby="weather-title">
                <span class="dash-weather-mark dash-icon-well dash-icon-well--weather dash-icon-well--{{ $weatherIconType }}" aria-hidden="true">
                    @if ($weatherIconType === 'storm')
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                            <path d="M17.5 16H7a4 4 0 0 1-.5-7.97A5.5 5.5 0 0 1 17.2 7.2 3.5 3.5 0 0 1 17.5 16Z" fill="currentColor" fill-opacity="0.16"/>
                            <path d="m13 12-2.25 4h2.5L11 21"/>
                        </svg>
                    @elseif ($weatherIconType === 'rain')
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                            <path d="M17.5 15H7a4 4 0 0 1-.5-7.97A5.5 5.5 0 0 1 17.2 6.2 3.5 3.5 0 0 1 17.5 15Z" fill="currentColor" fill-opacity="0.16"/>
                            <path d="M8.5 18.25 7.5 20.5M12.5 18.25 11.5 20.5M16.5 18.25 15.5 20.5"/>
                        </svg>
                    @elseif ($weatherIconType === 'clear')
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                            <circle cx="12" cy="12" r="4.25" fill="currentColor" fill-opacity="0.20"/>
                            <path d="M12 2.75v2M12 19.25v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2.75 12h2M19.25 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>
                        </svg>
                    @else
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                            <path d="M12.5 5.25V3.5M17.3 7.2l1.25-1.25M19.5 12h1.75M7.7 7.2 6.45 5.95" class="sn-weather-sun-ray"/>
                            <path d="M15.85 11.2a3.75 3.75 0 0 0-6.25-2.6" class="sn-weather-sun-arc"/>
                            <path d="M16.75 19H7.25a3.75 3.75 0 0 1-.4-7.48 4.75 4.75 0 0 1 9.18-1.15A3.25 3.25 0 0 1 16.75 19Z" fill="currentColor" fill-opacity="0.16"/>
                        </svg>
                    @endif
                </span>
                <div class="dash-weather-main">
                    <h2 id="weather-title">Kondisi Cuaca</h2>
                    <p class="dash-location">{{ $weatherForecast['location'] ?? 'Wilayah belum tersedia' }}</p>
                    @if (is_array($forecastCurrent) && is_numeric($forecastCurrent['temperature'] ?? null))
                        <div class="dash-weather-headline">
                            <p class="dash-temperature"><span data-countup data-countup-target="{{ (int) round($forecastCurrent['temperature']) }}" data-countup-format="plain">{{ number_format($forecastCurrent['temperature'], 0) }}</span><span>°C</span></p>
                            <p class="dash-condition">{{ $forecastCurrent['condition'] ?: 'Kondisi belum tersedia' }}</p>
                        </div>
                    @else
                        <p class="dash-condition dash-unavailable">Prakiraan belum tersedia</p>
                    @endif
                </div>
                <dl class="dash-weather-details">
                    @if (($weatherIsActual || $scenarioWeather) && is_array($forecastCurrent))
                        @if ($scenarioWeather)
                            <div><dt>Peluang hujan</dt><dd>{{ $forecastCurrent['rain_probability_pct'] }}%</dd></div>
                        @elseif (is_numeric($forecastCurrent['rain_mm'] ?? null))
                            <div><dt>Curah hujan</dt><dd>{{ number_format($forecastCurrent['rain_mm'], 1) }} mm</dd></div>
                        @endif
                        @if (is_numeric($forecastCurrent['humidity'] ?? null))
                            <div><dt>Kelembapan udara</dt><dd>{{ $forecastCurrent['humidity'] }}%</dd></div>
                        @endif
                        @if (is_numeric($forecastCurrent['wind_kmh'] ?? null))
                            <div><dt>Kecepatan angin</dt><dd>{{ number_format($forecastCurrent['wind_kmh'], 0) }} km/jam</dd></div>
                        @endif
                    @elseif ($weatherIsSimulated)
                        <div><dt>Peluang hujan</dt><dd>{{ $demoWeather['rain_chance'] ?? '—' }}%</dd></div>
                        <div><dt>Kecepatan angin</dt><dd>{{ $demoWeather['wind_kmh'] ?? '—' }} km/jam</dd></div>
                        <div><dt>Sumber</dt><dd>Data contoh</dd></div>
                    @else
                        <div><dt>Data cuaca</dt><dd>Belum tersedia</dd></div>
                    @endif
                </dl>
                <p class="dash-weather-note">
                    @if ($scenarioWeather)
                        {{ $training['source'] }} · {{ $weatherUpdatedLabel }} · <a href="https://www.bmkg.go.id/cuaca" target="_blank" rel="noopener noreferrer">Lihat prakiraan resmi BMKG ↗</a>
                    @elseif ($weatherIsActual)
                        Prakiraan BMKG untuk wilayah administrasi. Pembaruan sumber: {{ $weatherUpdatedLabel }}.
                    @elseif ($weatherIsSimulated)
                        Lihat prakiraan terkini di BMKG.
                    @else
                        {{ $weatherForecast['message'] ?? 'Sumber prakiraan belum tersedia.' }}
                    @endif
                </p>
            </article>

            <article class="dash-alert bento-card" data-reveal data-reveal-delay="90" aria-labelledby="alert-title">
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

            <div class="dash-mid-pair" aria-label="Pemantauan tanah dan statistik kejadian">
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
                            <p class="dash-soil-value">{{ isset($region['soil']) ? $region['soil'].'%' : 'Belum tersedia' }}</p>
                        </div>
                    </div>
                    @if ($region)
                        <p class="dash-soil-desc">{{ $region['site'] }} · Muka air {{ isset($region['water']) ? $region['water'].' cm' : 'belum tersedia' }}</p>
                        <span class="dash-status-label">{{ $training['source'] }} · {{ \Carbon\Carbon::parse($region['updated_at'])->format('H:i') }} WIB</span>
                    @else
                    <p class="dash-soil-desc">SiagaNow belum memiliki sensor tanah terverifikasi untuk wilayah ini.</p>
                    <span class="dash-status-label">Data belum tersedia</span>
                    @endif
                </article>

                <article class="dash-sim-stats bento-card" data-reveal data-reveal-delay="170" aria-labelledby="sim-stats-title">
                    <div class="dash-sim-stats-head">
                        <span class="dash-stat-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M3 12h4l2.5-7 5 14 2.5-7h4"/></svg></span>
                        <div class="dash-sim-stats-copy">
                            <h2 id="sim-stats-title">Statistik kejadian</h2>
                            <span class="dash-status-label">{{ isset($training) ? $demoStatistics['period_days'].' hari' : ($demoMode ? 'Data simulasi' : 'Belum tersedia') }}</span>
                        </div>
                    </div>
                    <div class="dash-sim-metrics">
                        <div class="dash-sim-metric">
                            <p class="dash-stat-value">
                                @if ($demoMode)
                                    <span data-countup data-countup-target="{{ (int) ($demoStatistics['events'] ?? 0) }}" data-countup-format="id">{{ number_format($demoStatistics['events'] ?? 0, 0, ',', '.') }}</span>
                                @else
                                    —
                                @endif
                            </p>
                            <span class="dash-sim-metric-label">Kejadian</span>
                        </div>
                        <div class="dash-sim-metric">
                            <p class="dash-stat-value">
                                @if ($demoMode)
                                    <span data-countup data-countup-target="{{ (int) ($demoStatistics['affected_people'] ?? 0) }}" data-countup-format="id">{{ number_format($demoStatistics['affected_people'] ?? 0, 0, ',', '.') }}</span>
                                @else
                                    —
                                @endif
                            </p>
                            <span class="dash-sim-metric-label">Terdampak</span>
                        </div>
                    </div>
                    <p class="dash-stat-note">{{ isset($training) ? $training['source'].' · '.$demoStatistics['note'] : ($demoMode ? 'Jumlah terdampak merupakan contoh perhitungan.' : 'Rekap kejadian dan korban belum tersedia.') }}</p>
                </article>
            </div>

            <article class="dash-disaster-stats bento-card" data-reveal data-reveal-delay="210" aria-labelledby="disaster-stats-title">
                <span class="dash-stats-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M3.5 20.5h17"/><path d="M7 16.5v-4.5"/><path d="M12 16.5V6.5"/><path d="M17 16.5v-7.5"/></svg></span>
                <div>
                    <h2 id="disaster-stats-title">Statistik Bencana Alam</h2>
                    @isset($training)
                    <p>{{ $demoStatistics['by_type']['Banjir'] }} banjir · {{ $demoStatistics['by_type']['Longsor'] }} longsor · {{ $demoStatistics['districts'] }} kecamatan</p>
                </div>
                <a href="{{ route('statistik-kejadian') }}">Lihat kejadian</a>
                    @else
                    <p>Rincian kejadian terverifikasi belum tersedia.</p>
                </div>
                <a href="https://data.bnpb.go.id/dataset/data-bencana-indonesia" target="_blank" rel="noopener noreferrer">Lihat sumber BNPB <span aria-hidden="true">↗</span></a>
                    @endisset
            </article>

            <article class="dash-bottom-provinces dash-provinces-left bento-card" data-reveal data-reveal-delay="250" aria-labelledby="provinces-title">
                <div>
                    <h2 id="provinces-title">Jumlah Provinsi Terdampak</h2>
                    <p>{{ $demoStatistics['provinces'] ?? 'Belum tersedia' }}</p>
                    <small>{{ $demoStatistics['province'] ?? 'Belum ada rekap provinsi terverifikasi.' }}</small>
                </div>
                <img src="{{ asset('images/dashboard-indonesia-map-soft.png') }}" alt="Peta kepulauan Indonesia">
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
                                <a id="story-link" href="{{ route('news.show', $story['slug']) }}">Baca cerita</a>
                                <a id="story-next" href="{{ route('news.show', $stories[1]['slug'] ?? $story['slug']) }}">Selanjutnya ›</a>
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
                                        document.getElementById('story-summary').textContent = story.summary;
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
        <article class="dash-bottom-cta bento-card" data-reveal data-reveal-delay="280">
            <div class="dash-bottom-cta-left">
                <span class="dash-report-mark dash-icon-well dash-icon-well--emerald" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M14 3.5H7a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8.5L14 3.5Z" fill="currentColor" fill-opacity="0.16"/><path d="M14 3.5v5h5"/><path d="M12 11.5v5"/><path d="M9.5 14h5"/></svg>
                </span>
                <div class="dash-bottom-cta-copy">
                    <h2>Buat Laporan Bencana</h2>
                    <p>Laporkan kejadian banjir atau tanah longsor di sekitar Anda untuk membantu proses verifikasi petugas.</p>
                </div>
            </div>
            <a class="dash-bottom-cta-btn" href="{{ route('report') }}">Buat laporan sekarang <span aria-hidden="true">→</span></a>
        </article>
    </section>
</main>
