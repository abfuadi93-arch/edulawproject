@props(['opportunities' => collect(), 'publications' => collect()])

<section id="peluang-riset" class="home-listings" aria-label="Peluang dan riset">
    <div class="section-shell home-listings-grid">
        <div id="opportunities" class="min-w-0 scroll-mt-24">
            <h2 class="home-ruled">Peluang terdekat</h2>
            @forelse ($opportunities as $opportunity)
                <article data-home-opportunity>
                    <a href="{{ route('opportunities.show', $opportunity->slug) }}">
                        <div>
                            @if ($opportunity->deadline && ! $opportunity->deadline_varies)
                                <p class="sr-only">Batas akhir {{ $opportunity->deadline_display }}</p>
                                <p class="home-day" aria-hidden="true">{{ $opportunity->deadline->format('d') }}</p>
                                <p class="home-month" aria-hidden="true">{{ $opportunity->deadline->locale('id')->translatedFormat('M Y') }}</p>
                            @else
                                <p class="home-month">{{ $opportunity->deadline_varies ? 'Sesuai program studi' : 'Tenggat fleksibel' }}</p>
                            @endif
                        </div>
                        <div class="min-w-0">
                            <p class="home-kicker uppercase">{{ $opportunity->display_type }}</p>
                            <h3>{{ $opportunity->title }}</h3>
                            @if ($opportunity->organizer)<p class="home-byline">{{ $opportunity->organizer }}</p>@endif
                        </div>
                    </a>
                </article>
            @empty
                <p class="home-byline">Belum ada peluang yang sedang dibuka.</p>
            @endforelse
            <a href="{{ route('opportunities.index') }}" class="home-more">Semua Peluang →</a>
        </div>

        <div id="riset-publikasi" class="min-w-0 scroll-mt-24">
            <h2 class="home-ruled">Riset dan publikasi</h2>
            @forelse ($publications as $publication)
                @php
                    $publicationDate = $publication->publication_date_display;
                    $authorNames = $publication->authors->pluck('name')->map(fn ($name): string => trim((string) $name))->filter()->take(2)->join(', ');
                @endphp
                <article data-home-publication>
                    <a href="{{ route('publications.show', $publication->slug) }}">
                        <div class="home-photo home-page">
                            <x-home.media-fallback kind="publication" />
                            @if ($publication->cover_image_url)
                                <x-responsive-image :src="$publication->cover_image_url" alt="Sampul {{ $publication->title }}" :widths="[96, 160, 240]" sizes="84px" width="160" height="226" onerror="this.remove()" />
                            @endif
                        </div>
                        <div class="min-w-0">
                            <p class="home-kicker uppercase">{{ $publication->type?->name ?? 'Publikasi' }}</p>
                            <h3>{{ $publication->title }}</h3>
                            <p class="home-byline">{{ collect([$authorNames, in_array($publicationDate, ['Belum diketahui', '-', null, ''], true) ? null : $publicationDate])->filter()->join(' · ') }}</p>
                        </div>
                    </a>
                </article>
            @empty
                <p class="home-byline">Publikasi sedang disiapkan.</p>
            @endforelse
            <a href="{{ route('publications.index') }}" class="home-more">Semua Publikasi →</a>
        </div>
    </div>
</section>
