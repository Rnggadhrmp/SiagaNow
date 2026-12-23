<span class="sn-weather-symbol">
<svg viewBox="0 0 112 100" fill="none" focusable="false">
    <defs>
        <linearGradient id="sn-cloud" x2="0" y2="1">
            <stop stop-color="{{ $weatherIconType === 'storm' ? '#ACC3DB' : '#fff' }}"/>
            <stop offset="1" stop-color="{{ $weatherIconType === 'storm' ? '#506B91' : '#ACD8F1' }}"/>
        </linearGradient>
        <radialGradient id="sn-gold">
            <stop stop-color="#FFF6BA"/><stop offset="1" stop-color="#FFB444"/>
        </radialGradient>
        <radialGradient id="sn-gleam">
            <stop stop-color="#FFE397" stop-opacity=".55"/><stop offset="1" stop-color="#FFD65D" stop-opacity="0"/>
        </radialGradient>
        <path id="sn-cloud-shape" d="M27 71a15 15 0 0 1-1-30 25 25 0 0 1 48-3 17 17 0 1 1 6 33Z"/>
    </defs>
    @if ($weatherIconType === 'unknown')
        <path d="M36 38h40M26 50h60M36 62h40" stroke="#C7E6E7" stroke-width="5" stroke-linecap="round"/>
    @else
        @if ($night || in_array($weatherIconType, ['clear','partly-cloudy'], true))
            <g transform="{{ $weatherIconType === 'clear' ? 'translate(56 50)' : 'translate(36 32) scale(.68)' }}">
                @if ($night)
                    <path fill="#FFE7A2" d="M8-32A33 33 0 1 0 32 11 29 29 0 0 1 8-32Z"/>
                    <path class="sn-stars" fill="white" d="M19-29l2 6 6 2-6 2-2 6-2-6-6-2 6-2ZM36-13l1 4 4 1-4 1-1 4-1-4-4-1 4-1ZM-33-33l1 4 4 1-4 1-1 4-1-4-4-1 4-1Z"/>
                @else
                    <circle r="48" fill="url(#sn-gleam)"/>
                    <g class="sn-rays" stroke="#FFDA76" stroke-linecap="round" stroke-width="5">
                        @for ($ray = 0; $ray < 10; $ray++)
                            <path d="M0-31v-8" transform="rotate({{ $ray * 36 }})"/>
                        @endfor
                    </g>
                    <circle r="23" fill="url(#sn-gold)"/>
                @endif
            </g>
        @endif
        @if ($weatherIconType !== 'clear')
            @for ($i = 0; $i < $drops; $i++)
                <path class="sn-drop" d="M{{ 29 + ($i * 23) % 59 }} 76l-3 8" stroke="#83D9FF" stroke-width="3"
                      stroke-linecap="round" style="--fall:{{ 1250 + ($i % 3) * 160 }}ms;--phase:-{{ 211 + $i * 313 }}ms"/>
            @endfor
        @endif
    @endif
</svg>
@if (!in_array($weatherIconType, ['unknown', 'clear'], true))
    {{-- Move the small SVG surfaces as units, keeping their paths static. --}}
    <svg class="sn-cloud-far" viewBox="0 0 112 100" focusable="false">
        <use href="#sn-cloud-shape" transform="translate(26 -4) scale(.78)" fill="#81ADCA"/>
    </svg>
    <svg class="sn-cloud-near" viewBox="0 0 112 100" focusable="false">
        <use href="#sn-cloud-shape" fill="url(#sn-cloud)"/>
        @if ($weatherIconType === 'storm')
            <use class="sn-cloud-light" href="#sn-cloud-shape" fill="#EFF6FF" opacity=".12"/>
        @endif
    </svg>
@endif
</span>
