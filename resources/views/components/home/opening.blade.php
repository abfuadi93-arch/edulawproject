@props(['hero' => null, 'lead' => null, 'isPick' => false, 'latest' => collect()])

@php
    $slogan = trim((string) ($hero?->title ?? 'Hukum yang Mencerahkan, Pengetahuan yang Berdampak.'));
@endphp

<section id="artikel-terbaru" class="home-opening scroll-mt-20" aria-labelledby="home-slogan">
    <div class="section-shell">
        <div class="home-strip">
            <h1 id="home-slogan">{{ $slogan }}</h1>
            <p>{{ now('Asia/Jakarta')->locale('id')->translatedFormat('l, j F Y') }}</p>
        </div>

        @if ($lead)
            <div class="home-front">
                <div class="min-w-0">
                    <h2 class="home-heading">{{ $isPick ? 'Pilihan Editor' : 'Tulisan utama' }}</h2>
                    <article class="home-lead" data-home-lead>
                        <a href="{{ route('insights.show', $lead->slug) }}">
                            <div class="home-photo">
                                <x-home.media-fallback kind="editorial" />
                                @if ($lead->cover_image_url)
                                    <x-responsive-image :src="$lead->cover_image_url" :alt="'Sampul '.$lead->title" :widths="[480, 640, 960, 1280]" sizes="(min-width: 1280px) 560px, (min-width: 1024px) 46vw, 100vw" width="960" height="640" fetchpriority="high" loading="eager" onerror="this.remove()" />
                                @endif
                            </div>
                            <h3>{{ typo($lead->title) }}</h3>
                            @if ($lead->excerpt)<p class="home-lead-text">{{ typo($lead->excerpt) }}</p>@endif
                            <p class="home-byline"><strong>{{ $lead->display_author }}</strong>@if ($lead->published_at) · <span class="nobr">{{ $lead->published_at->locale('id')->translatedFormat('j F Y') }}</span>@endif{{ $lead->article_format ? ' · '.$lead->article_format->label() : '' }}{{ $lead->reading_time ? ' · '.$lead->reading_time.' menit baca' : '' }}</p>
                        </a>
                    </article>
                </div>

                <div class="min-w-0">
                    <h2 class="home-heading">Terbaru <a href="{{ route('insights.index') }}">Semua Editorial →</a></h2>
                    @foreach ($latest as $insight)
                        <article class="home-item" data-home-insight>
                            <a href="{{ route('insights.show', $insight->slug) }}">
                                <div class="min-w-0">
                                    <h3>{{ typo($insight->title) }}</h3>
                                    <p class="home-byline"><strong>{{ $insight->display_author }}</strong>@if ($insight->published_at) · <span class="nobr">{{ $insight->published_at->locale('id')->translatedFormat('j F Y') }}</span>@endif</p>
                                    @if ($insight->excerpt)<p class="home-item-text">{{ typo($insight->excerpt) }}</p>@endif
                                </div>
                                <div class="home-photo">
                                    <x-home.media-fallback kind="editorial" />
                                    @if ($insight->cover_image_url)
                                        <x-responsive-image :src="$insight->cover_image_url" alt="" :widths="[240, 320, 480, 640]" sizes="(min-width: 1024px) 168px, (min-width: 640px) 200px, 104px" width="480" height="360" onerror="this.remove()" />
                                    @endif
                                </div>
                            </a>
                        </article>
                    @endforeach
                </div>
            </div>
        @else
            <div class="home-empty-state my-8">
                <p class="text-sm leading-normal text-slate-600">Editorial terbaru sedang disiapkan.</p>
                <a href="{{ route('insights.index') }}" class="home-more">Semua Editorial →</a>
            </div>
        @endif
    </div>
</section>
