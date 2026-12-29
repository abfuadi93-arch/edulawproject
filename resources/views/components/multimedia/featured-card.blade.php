@props(['item'])

@php
    $summary = trim(strip_tags((string) $item->description));
    $newTab = $item->opens_externally;
@endphp

<article class="j-feature" data-featured-media>
    <a href="{{ $item->public_url }}" @if ($newTab) target="_blank" rel="noopener noreferrer" @endif class="j-photo j-photo-video" tabindex="-1" aria-hidden="true">
        @if ($item->thumbnail_url)
            <x-responsive-image :src="$item->thumbnail_url" :alt="$item->title" loading="eager" fetchpriority="high" :widths="[480, 640, 960]" sizes="(min-width: 1024px) 560px, 100vw" data-fallback="{{ $item->youtube_thumbnail_fallback_url }}" onerror="if (this.dataset.fallback) { this.src = this.dataset.fallback; this.dataset.fallback = ''; } else { this.remove(); }" />
        @endif
        <span class="j-play"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7L8 5Z"/></svg></span>
    </a>
    <div class="min-w-0">
        <p class="j-kicker">Video</p>
        <h3 id="featured-video-title"><a href="{{ $item->public_url }}" @if ($newTab) target="_blank" rel="noopener noreferrer" @endif>{{ typo($item->title) }}</a></h3>
        @if ($summary !== '')<p class="j-text j-clamp">{{ $summary }}</p>@endif
        <p class="j-meta">{{ collect([$item->published_at?->locale('id')->translatedFormat('j F Y') ?: 'Kanal resmi Edulaw', $item->duration])->filter()->join(' · ') }}</p>
        <div class="j-actions">
            <a href="{{ $item->public_url }}" @if ($newTab) target="_blank" rel="noopener noreferrer" @endif class="channel-head-action channel-head-action-primary" aria-label="Tonton {{ $item->title }}{{ $newTab ? ' di YouTube (membuka tab baru)' : '' }}">Tonton Video</a>
        </div>
    </div>
</article>
