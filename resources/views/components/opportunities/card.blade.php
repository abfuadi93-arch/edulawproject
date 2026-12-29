@props(['opportunity'])

@php
    $isOpen = $opportunity->is_open_for_applications;
@endphp

<article class="j-row" data-opportunity-card>
    <a href="{{ route('opportunities.show', $opportunity->slug) }}" class="j-photo j-photo-poster j-photo-contain" tabindex="-1" aria-hidden="true">
        @if ($opportunity->poster_url)
            <x-responsive-image :src="$opportunity->poster_url" :alt="'Poster '.$opportunity->title" width="640" height="800" loading="lazy" decoding="async" :widths="[160, 240, 320]" sizes="96px" />
        @endif
    </a>
    <div class="min-w-0">
        <p class="j-kicker">{{ $opportunity->display_type }}</p>
        <h3><a href="{{ route('opportunities.show', $opportunity->slug) }}" data-card-detail-link>{{ typo($opportunity->title) }}</a></h3>
        <p class="j-meta j-meta-short">{{ collect([$opportunity->organizer, $opportunity->display_format, $opportunity->location, $opportunity->target_audience ? 'Target: '.$opportunity->target_audience : null])->filter()->unique()->join(' · ') }}</p>
        @if ($opportunity->card_summary)<p class="j-text j-clamp">{{ typo($opportunity->card_summary) }}</p>@endif
        <p class="j-due">{{ $opportunity->deadline_display }} <span>· {{ $isOpen ? $opportunity->deadline_relative_label : 'Pendaftaran ditutup' }}</span></p>
        @if ($opportunity->external_url)
            <a href="{{ $opportunity->external_url }}" target="_blank" rel="noopener noreferrer" class="j-link" aria-label="Informasi resmi {{ $opportunity->title }} (membuka tab baru)">Informasi Resmi ↗</a>
        @endif
    </div>
</article>
