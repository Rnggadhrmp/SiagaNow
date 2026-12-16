@props([
    'eyebrow' => null,
    'title',
    'description' => null,
    'id' => 'page-title',
    'compact' => false,
])

<section {{ $attributes->class(['sn-page-intro', 'sn-page-intro--compact' => $compact]) }} aria-labelledby="{{ $id }}">
    <div class="sn-page-intro-body">
        @if ($eyebrow)
            <p class="sn-page-intro-eyebrow">{{ $eyebrow }}</p>
        @endif
        <h1 id="{{ $id }}" class="sn-page-intro-title">{{ $title }}</h1>
        @if ($description)
            <p class="sn-page-intro-description">{{ $description }}</p>
        @endif
        @if (isset($meta))
            <div class="sn-page-intro-meta">{{ $meta }}</div>
        @endif
    </div>

    @if (isset($icon) || isset($actions))
        <div class="sn-page-intro-aside">
            @if (isset($icon))
                <div class="sn-page-intro-icon" aria-hidden="true">{{ $icon }}</div>
            @endif
            @if (isset($actions))
                {{ $actions }}
            @endif
        </div>
    @endif
</section>
