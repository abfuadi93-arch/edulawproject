@props(['programs' => collect(), 'hasActive' => true, 'video' => null])

<section id="program-edulaw" class="home-band scroll-mt-20 text-white" aria-labelledby="home-programs-title">
    <div @class(['section-shell', 'home-band-grid' => (bool) $video])>
        @if ($video)
            <article id="multimedia" class="home-band-video" data-home-multimedia data-home-multimedia-featured>
                <a href="{{ $video->public_url }}" @if ($video->opens_externally) target="_blank" rel="noopener noreferrer" @endif aria-label="Tonton {{ $video->title }}{{ $video->opens_externally ? ' di YouTube (membuka tab baru)' : '' }}">
                    <div class="home-photo">
                        @if ($video->thumbnail_url)
                            <x-responsive-image :src="$video->thumbnail_url" alt="{{ $video->title }}" :widths="[480, 640, 960]" sizes="(min-width: 1024px) 56vw, 100vw" width="960" height="540" data-fallback="{{ $video->youtube_thumbnail_fallback_url }}" onerror="if (this.dataset.fallback) { this.src = this.dataset.fallback; this.dataset.fallback = ''; } else { this.remove(); }" />
                        @endif
                        <span class="home-play" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7L8 5Z"/></svg></span>
                    </div>
                    <p class="home-kicker uppercase">Video</p>
                    <h3>{{ $video->title }}</h3>
                </a>
            </article>
        @endif

        <div class="min-w-0">
            <h2 id="home-programs-title">Program dan diskusi</h2>

            @if (! $hasActive && \App\Models\ProgramSubscriber::formEnabled())
                <div class="mt-6"><x-program.notify-form source="home" /></div>
            @endif

            <div class="home-band-list">
                @forelse ($programs as $program)
                    @php
                        $eventDate = $program->event_date ?? $program->starts_at;
                        $statusLabel = match ($program->status) {
                            'ongoing' => 'Sedang berlangsung',
                            'archived' => 'Program terdahulu',
                            default => 'Akan datang',
                        };
                    @endphp
                    <article data-home-program>
                        <a href="{{ route('programs.show', $program->slug) }}">
                            <h3>{{ $program->display_title }}</h3>
                            <p class="home-byline">{{ collect([$statusLabel, $eventDate?->locale('id')->translatedFormat('d F Y')])->filter()->join(' · ') }}</p>
                        </a>
                    </article>
                @empty
                    <p class="home-byline">Program terbaru sedang disiapkan.</p>
                @endforelse
            </div>

            <p class="home-band-links">
                <a href="{{ route('programs.index') }}" class="home-more">Semua Program →</a>
                @if ($video)<a href="{{ route('multimedia.index') }}" class="home-more">Semua Video →</a>@endif
            </p>
        </div>
    </div>
</section>
