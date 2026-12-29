@props(['item'])

@php
    $newTab = $item->opens_externally;
    $summary = \Illuminate\Support\Str::squish(html_entity_decode(strip_tags(preg_replace('/<\/(?:p|div|li)>|<br\s*\/?\s*>/i', ' ', (string) $item->description)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
@endphp

<article class="j-card" data-secondary-media>
    <a href="{{ $item->public_url }}" @if ($newTab) target="_blank" rel="noopener noreferrer" @endif aria-label="Tonton {{ $item->title }}{{ $newTab ? ' di YouTube (membuka tab baru)' : '' }}">
        <div class="j-photo j-photo-video">
            @if ($item->thumbnail_url)
                <x-responsive-image :src="$item->thumbnail_url" :alt="$item->title" loading="lazy" :widths="[320, 480, 640]" sizes="(min-width: 1024px) 400px, (min-width: 640px) 50vw, 100vw" data-fallback="{{ $item->youtube_thumbnail_fallback_url }}" onerror="if (this.dataset.fallback) { this.src = this.dataset.fallback; this.dataset.fallback = ''; } else { this.remove(); }" />
            @endif
            <span class="j-play" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7L8 5Z"/></svg></span>
        </div>
        <h3>{{ typo($item->title) }}</h3>
        <p class="j-meta">{{ collect([$item->published_at?->locale('id')->translatedFormat('j F Y') ?: $item->display_type, $item->duration])->filter()->join(' · ') }}</p>
        @if ($summary !== '')<p class="j-text j-clamp" data-media-summary>{{ $summary }}</p>@endif
    </a>
</article>
