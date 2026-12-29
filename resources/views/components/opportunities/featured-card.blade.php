@props(['opportunity'])

<article class="j-feature j-feature-poster" data-featured-opportunity>
    <a href="{{ route('opportunities.show', $opportunity->slug) }}" class="j-photo j-photo-poster j-photo-contain" tabindex="-1" aria-hidden="true">
        @if ($opportunity->poster_url)
            <x-responsive-image :src="$opportunity->poster_url" :alt="'Poster '.$opportunity->title" width="640" height="800" decoding="async" loading="eager" onerror="this.remove()" :widths="[320, 480, 640]" sizes="300px" />
        @endif
    </a>
    <div class="min-w-0">
        <p class="j-kicker">{{ $opportunity->display_type }}</p>
        <h3 id="featured-opportunity-title"><a href="{{ route('opportunities.show', $opportunity->slug) }}" data-card-detail-link>{{ typo($opportunity->title) }}</a></h3>
        @if (filled($opportunity->excerpt))<p class="j-text j-clamp">{{ typo($opportunity->card_summary) }}</p>@endif
        <p class="j-meta j-meta-short">{{ collect([$opportunity->organizer, $opportunity->display_format, $opportunity->location, $opportunity->target_audience ? 'Target: '.$opportunity->target_audience : null])->filter()->unique()->join(' · ') }}</p>
        <p class="j-due">{{ $opportunity->deadline_display }} <span>· {{ $opportunity->deadline_relative_label }}</span></p>
        <div class="j-actions">
            <a href="{{ $opportunity->external_url }}" target="_blank" rel="noopener noreferrer" class="channel-head-action channel-head-action-primary" aria-label="Lihat informasi resmi {{ $opportunity->title }}">Informasi Resmi ↗</a>
            @foreach ($opportunity->optional_links as $optionalLink)
                <a href="{{ $optionalLink['url'] }}" target="_blank" rel="noopener noreferrer" class="channel-head-action" aria-label="{{ $optionalLink['label'] }} untuk {{ $opportunity->title }}">{{ $optionalLink['label'] }} ↗</a>
            @endforeach
        </div>
    </div>
</article>
