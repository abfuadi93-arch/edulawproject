@props(['publications' => collect(), 'programs' => collect(), 'hasActive' => true, 'video' => null, 'opportunities' => collect()])

<section id="peluang-riset" class="home-channels" aria-label="Riset, program, dan peluang">
    <div class="section-shell home-channels-grid">
        <div id="riset-publikasi" class="min-w-0 scroll-mt-24">
            <h2 class="home-heading">Riset <a href="{{ route('publications.index') }}">Semua Publikasi →</a></h2>
            @forelse ($publications as $publication)
                @php
                    $publicationDate = $publication->publication_date_display;
                    $authorNames = $publication->authors->pluck('name')->map(fn ($name): string => trim((string) $name))->filter()->take(2)->join(', ');
                    $shownDate = in_array($publicationDate, ['Belum diketahui', '-', null, ''], true) ? null : $publicationDate;
                @endphp
                <article class="home-row home-row-cover" data-home-publication>
                    <a href="{{ route('publications.show', $publication->slug) }}">
                        <div class="home-photo home-page">
                            <x-home.media-fallback kind="publication" />
                            @if ($publication->cover_image_url)
                                <x-responsive-image :src="$publication->cover_image_url" :alt="'Sampul '.$publication->title" :widths="[96, 160, 240]" sizes="(min-width: 1280px) 96px, 72px" width="160" height="226" onerror="this.remove()" />
                            @endif
                        </div>
                        <div class="min-w-0">
                            <h3>{{ typo($publication->title) }}</h3>
                            <p class="home-byline">{{ $authorNames }}@if ($shownDate){{ $authorNames !== '' ? ' · ' : '' }}<span class="nobr">{{ $shownDate }}</span>@endif</p>
                        </div>
                    </a>
                </article>
            @empty
                <p class="home-byline">Publikasi sedang disiapkan.</p>
            @endforelse
        </div>

        <div id="program-edulaw" class="min-w-0 scroll-mt-24">
            <h2 class="home-heading">Program <a href="{{ route('programs.index') }}">Semua Program →</a></h2>
            @if (! $hasActive && \App\Models\ProgramSubscriber::formEnabled())
                <div class="mb-5"><x-program.notify-form source="home" /></div>
            @endif
            @if ($video)
                <article id="multimedia" class="home-row" data-home-multimedia data-home-multimedia-featured>
                    <a href="{{ $video->public_url }}" @if ($video->opens_externally) target="_blank" rel="noopener noreferrer" @endif aria-label="Tonton {{ $video->title }}{{ $video->opens_externally ? ' di YouTube (membuka tab baru)' : '' }}">
                        <div class="home-photo home-video">
                            @if ($video->thumbnail_url)
                                <x-responsive-image :src="$video->thumbnail_url" :alt="$video->title" :widths="[480, 640, 960]" sizes="(min-width: 1024px) 380px, 100vw" width="640" height="360" data-fallback="{{ $video->youtube_thumbnail_fallback_url }}" onerror="if (this.dataset.fallback) { this.src = this.dataset.fallback; this.dataset.fallback = ''; } else { this.remove(); }" />
                            @endif
                            <span class="home-play" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7L8 5Z"/></svg></span>
                        </div>
                        <h3>{{ typo($video->title) }}</h3>
                        <p class="home-byline">Video</p>
                    </a>
                </article>
            @endif
            @forelse ($programs as $program)
                @php
                    $eventDate = $program->event_date ?? $program->starts_at;
                    $statusLabel = match ($program->status) {
                        'ongoing' => 'Sedang berlangsung',
                        'archived' => 'Program terdahulu',
                        default => 'Akan datang',
                    };
                @endphp
                <article class="home-row" data-home-program>
                    <a href="{{ route('programs.show', $program->slug) }}">
                        <h3>{{ $program->display_title }}</h3>
                        <p class="home-byline">{{ collect([$statusLabel, $eventDate?->locale('id')->translatedFormat('j F Y')])->filter()->join(' · ') }}</p>
                    </a>
                </article>
            @empty
                <p class="home-byline">Program terbaru sedang disiapkan.</p>
            @endforelse
            @if ($video)<a href="{{ route('multimedia.index') }}" class="home-more">Semua Video →</a>@endif
        </div>

        <div id="opportunities" class="min-w-0 scroll-mt-24">
            <h2 class="home-heading">Peluang <a href="{{ route('opportunities.index') }}">Semua Peluang →</a></h2>
            @forelse ($opportunities as $opportunity)
                <article class="home-row" data-home-opportunity>
                    <a href="{{ route('opportunities.show', $opportunity->slug) }}">
                        <h3>{{ typo($opportunity->title) }}</h3>
                        <p class="home-byline">{{ $opportunity->display_type }}{{ $opportunity->organizer ? ' · '.$opportunity->organizer : '' }}</p>
                        <p class="home-deadline">
                            @if ($opportunity->deadline_varies)
                                Tenggat sesuai program studi
                            @elseif ($opportunity->deadline)
                                Batas akhir {{ $opportunity->deadline_display }}
                            @else
                                Tenggat fleksibel
                            @endif
                        </p>
                    </a>
                </article>
            @empty
                <p class="home-byline">Belum ada peluang yang sedang dibuka.</p>
            @endforelse
        </div>
    </div>
</section>
