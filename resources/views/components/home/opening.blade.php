@props([
    'hero' => null,
    'lead' => null,
    'companions' => collect(),
    'popular' => collect(),
    'hasPopular' => false,
    'topics' => collect(),
])

@php
    $slogan = trim((string) ($hero?->title ?? 'Hukum yang Mencerahkan, Pengetahuan yang Berdampak.'));
@endphp

<section id="artikel-terbaru" class="home-opening scroll-mt-20" aria-labelledby="home-slogan">
    <div class="section-shell">
        <div class="home-strip">
            <h1 id="home-slogan">{{ $slogan }}</h1>
            <p>{{ now('Asia/Jakarta')->locale('id')->translatedFormat('l, d F Y') }}</p>
        </div>

        @if ($lead)
            <div class="home-front">
                <div class="min-w-0">
                    <article class="home-cover" data-home-lead>
                        <a href="{{ route('insights.show', $lead->slug) }}">
                            @if ($lead->cover_image_url)
                                <x-responsive-image :src="$lead->cover_image_url" alt="Sampul {{ $lead->title }}" :widths="[480, 768, 960, 1280]" sizes="(min-width: 1280px) 800px, (min-width: 1024px) 64vw, 100vw" width="960" height="540" fetchpriority="high" loading="eager" onerror="this.remove()" />
                            @endif
                            <div class="home-cover-body">
                                <p class="home-kicker uppercase">Tulisan Terbaru</p>
                                <h2>{{ $lead->title }}</h2>
                                @if ($lead->excerpt)<p class="home-cover-text">{{ $lead->excerpt }}</p>@endif
                                <p class="home-byline">{{ $lead->display_author }}@if ($lead->published_at) · {{ $lead->published_at->locale('id')->translatedFormat('d F Y') }}@endif{{ $lead->article_format ? ' · '.$lead->article_format->label() : '' }}{{ $lead->reading_time ? ' · '.$lead->reading_time.' menit baca' : '' }}</p>
                            </div>
                        </a>
                    </article>

                    @if ($companions->isNotEmpty())
                        <div class="home-companions">
                            @foreach ($companions as $insight)
                                <article data-home-insight>
                                    <a href="{{ route('insights.show', $insight->slug) }}">
                                        <div class="home-photo">
                                            <x-home.media-fallback kind="editorial" />
                                            @if ($insight->cover_image_url)
                                                <x-responsive-image :src="$insight->cover_image_url" alt="Sampul {{ $insight->title }}" :widths="[240, 480, 640]" sizes="(min-width: 1024px) 260px, (min-width: 640px) 30vw, 116px" width="480" height="320" onerror="this.remove()" />
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <p class="home-kicker uppercase">{{ $insight->featured && $loop->first ? 'Pilihan Editor' : $insight->display_type }}</p>
                                            <h3>{{ $insight->title }}</h3>
                                            <p class="home-byline">{{ $insight->display_author }}</p>
                                        </div>
                                    </a>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="home-ranking">
                    @if ($popular->isNotEmpty())
                        <h2>{{ $hasPopular ? 'Paling banyak dibaca' : 'Tulisan lainnya' }}</h2>
                        <ol @class(['home-ranking-plain' => ! $hasPopular])>
                            @foreach ($popular as $insight)
                                <li data-home-popular>
                                    <a href="{{ route('insights.show', $insight->slug) }}">
                                        @if ($hasPopular)<span class="home-rank" aria-hidden="true">{{ $loop->iteration }}</span>@endif
                                        <div class="min-w-0">
                                            <h3>{{ $insight->title }}</h3>
                                            <p class="home-byline">{{ $insight->display_author }}</p>
                                        </div>
                                    </a>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                    <a href="{{ route('insights.index') }}" class="home-more">Semua Editorial →</a>
                </div>
            </div>
        @else
            <div class="home-empty-state my-8">
                <p class="text-sm leading-normal text-slate-600">Editorial terbaru sedang disiapkan.</p>
                <a href="{{ route('insights.index') }}" class="home-more">Semua Editorial →</a>
            </div>
        @endif

        @if ($topics->isNotEmpty())
            <nav id="topik-editorial" class="home-topics" aria-label="Topik editorial">
                <span>Topik</span>
                <ul>
                    @foreach ($topics as $topic)
                        <li><a href="{{ $topic['url'] }}">{{ $topic['name'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif
    </div>
</section>
