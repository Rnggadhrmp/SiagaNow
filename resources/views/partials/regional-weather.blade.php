@php($weatherIconType = 'unknown')
@php($night = false)
@php($drops = 0)
            <article class="dash-weather dash-weather--{{ $weatherIconType }} bento-card" data-reveal data-reveal-delay="45" data-local-weather @if(request()->attributes->has('visitor_scope')) data-visitor @endif aria-labelledby="weather-title">
                <div class="dash-weather-art dash-weather-art--{{ $weatherIconType }}" aria-hidden="true">
                    <svg viewBox="0 0 760 220" preserveAspectRatio="xMidYMax slice" fill="none" focusable="false">
                        <defs>
                            <linearGradient id="snWxRidgeFar" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#A7F3D0" stop-opacity="0.20"/>
                                <stop offset="100%" stop-color="#064E3B" stop-opacity="0.02"/>
                            </linearGradient>
                            <linearGradient id="snWxRidgeMid" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#34D399" stop-opacity="0.18"/>
                                <stop offset="100%" stop-color="#022C22" stop-opacity="0.22"/>
                            </linearGradient>
                            <linearGradient id="snWxRidgeNear" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#042F25" stop-opacity="0.34"/>
                                <stop offset="100%" stop-color="#021E18" stop-opacity="0.46"/>
                            </linearGradient>
                        </defs>

                        {{-- West Sumatra mountain range silhouette (Bukit Barisan · Marapi & Singgalang) --}}
                        <path d="M0 198 C 82 178, 148 188, 228 164 C 296 144, 344 126, 408 148 C 464 114, 510 82, 558 122 C 594 96, 634 74, 678 106 C 712 130, 738 144, 760 138 L 760 220 L 0 220 Z" fill="url(#snWxRidgeFar)"/>
                        <path d="M0 208 C 96 192, 184 198, 272 176 C 344 158, 396 140, 466 162 C 526 138, 578 112, 636 146 C 682 130, 724 142, 760 156 L 760 220 L 0 220 Z" fill="url(#snWxRidgeMid)"/>
                        <path d="M0 214 C 128 202, 240 208, 356 188 C 454 172, 540 164, 646 184 C 692 176, 730 182, 760 190 L 760 220 L 0 220 Z" fill="url(#snWxRidgeNear)"/>
                    </svg>
                </div>
                <span class="dash-weather-mark dash-icon-well dash-icon-well--weather dash-icon-well--{{ $weatherIconType }}" aria-hidden="true">
                    @include('partials.weather-symbol')
                </span>
                <div class="dash-weather-main">
                    <h2 id="weather-title">Prakiraan Cuaca</h2>
                    <p class="dash-location">Pilih wilayah cuaca</p>
                    <div class="dash-weather-headline" data-headline></div>
                </div>
                <dl class="dash-weather-details"></dl>
                <div class="local-weather-tools">
                    <button type="button" data-choose>⌖ Pilih wilayah</button>
                    <button type="button" data-gps>Gunakan GPS</button>
                    <button type="button" data-refresh aria-label="Perbarui cuaca" title="Perbarui cuaca">↻</button>
                    <div data-picker hidden>
                        <select aria-label="Desa atau kelurahan di Sumatera Barat">
                            <option value="">Pilih desa atau kelurahan</option>
                        </select>
                    </div>
                    <span role="status"></span>
                </div>
                <p class="dash-weather-note">Prakiraan belum tersedia. Sumber prakiraan wilayah · BMKG.</p>
                <div data-periods tabindex="0" aria-label="Prakiraan berikutnya"></div>
                @foreach (['unknown','clear','clear:night','partly-cloudy','partly-cloudy:night','cloudy','cloudy:night','rain:3','rain:6','rain:10','storm'] as $symbol)
                    <template data-symbol="{{ $symbol }}">
                        @include('partials.weather-symbol', [
                            'weatherIconType' => explode(':', $symbol)[0],
                            'night' => str_ends_with($symbol, ':night'),
                            'drops' => $symbol === 'storm' ? 6 : (int) (explode(':', $symbol)[1] ?? 0),
                        ])
                    </template>
                @endforeach
                <script defer src="/js/local-weather.js"></script>
            </article>
