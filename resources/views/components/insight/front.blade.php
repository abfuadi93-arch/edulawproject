@props(['lead', 'popular', 'categoryName', 'publishedDate', 'readingTime', 'authorName', 'excerpt'])

<section class="editorial-front" aria-label="Tulisan utama">
    <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
        <div class="editorial-front-grid">
            <div class="min-w-0">
            <x-shared.ruled-heading>{{ $lead->editor_pick || $lead->featured ? 'Pilihan Editor' : 'Tulisan utama' }}</x-shared.ruled-heading>
            <article class="editorial-lead" data-featured-editorial="{{ $lead->id }}">
                <a href="{{ route('insights.show', $lead->slug) }}">
                    @if (filled($lead->cover_image) && edulaw_file_exists($lead->cover_image))
                        <div class="editorial-photo">
                            <x-responsive-image :src="$lead->cover_image_url" :alt="'Sampul '.$lead->title" loading="eager" fetchpriority="high" :widths="[480, 768, 960, 1280]" sizes="(min-width: 1280px) 790px, (min-width: 1024px) 62vw, 100vw" />
                        </div>
                    @endif
                    <p class="editorial-kicker">{{ $categoryName($lead) }}</p>
                    <h2>{{ $lead->title }}</h2>
                    @if ($excerpt($lead) !== '')<p class="editorial-lead-text">{{ $excerpt($lead) }}</p>@endif
                    <p class="editorial-byline">{{ $authorName($lead) }} · {{ $publishedDate($lead) }} · {{ $readingTime($lead) }}</p>
                </a>
            </article>
            </div>

            @if ($popular->isNotEmpty())
                <div class="editorial-ranking" id="editorial-popular">
                    <h2>Paling banyak dibaca</h2>
                    <ol>
                        @foreach ($popular as $article)
                            <li data-most-read-item>
                                <a href="{{ route('insights.show', $article->slug) }}">
                                    <span class="editorial-rank" aria-hidden="true">{{ $loop->iteration }}</span>
                                    <div class="min-w-0">
                                        <h3>{{ $article->title }}</h3>
                                        <p class="editorial-byline">{{ $authorName($article) }}</p>
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endif
        </div>
    </div>
</section>
