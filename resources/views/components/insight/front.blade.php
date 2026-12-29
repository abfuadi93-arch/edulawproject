@props(['lead', 'latest', 'fields', 'picks', 'popular'])

@php
    $archiveUrl = route('insights.index', ['archive' => 'latest']).'#insight-archive';
    $leadExcerpt = \Illuminate\Support\Str::squish(strip_tags((string) ($lead->excerpt ?: $lead->content)));
@endphp

<section class="j-section" aria-label="Tulisan utama dan terbaru">
    <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
        <div @class(['editorial-opening' => $latest->isNotEmpty()])>
            <div class="min-w-0">
                <x-shared.ruled-heading>{{ $lead->editor_pick || $lead->featured ? 'Pilihan Editor' : 'Tulisan utama' }}</x-shared.ruled-heading>
                <article class="entry entry-lead" data-featured-editorial="{{ $lead->id }}">
                    @if (filled($lead->cover_image) && edulaw_file_exists($lead->cover_image))
                        <a href="{{ route('insights.show', $lead->slug) }}" class="j-photo" tabindex="-1" aria-hidden="true">
                            <x-responsive-image :src="$lead->cover_image_url" alt="" loading="eager" fetchpriority="high" :widths="[480, 640, 960, 1280]" sizes="(min-width: 1024px) 570px, 100vw" />
                        </a>
                    @endif
                    <h3><a href="{{ route('insights.show', $lead->slug) }}">{{ $lead->title }}</a></h3>
                    <p class="entry-meta"><strong>{{ $lead->display_author }}</strong><time datetime="{{ $lead->published_at?->toDateString() }}">{{ $lead->published_at?->locale('id')->translatedFormat('d F Y') }}</time><span>{{ collect([$lead->article_format?->label(), max(1, (int) ($lead->reading_time ?: ceil(str_word_count(strip_tags((string) $lead->content)) / 200))).' menit baca'])->filter()->join(' · ') }}</span></p>
                    @if ($leadExcerpt !== '')<p class="entry-text">{{ \Illuminate\Support\Str::limit($leadExcerpt, 480, '…', true) }}</p>@endif
                </article>
            </div>

            @if ($latest->isNotEmpty())
                <div class="min-w-0">
                    <x-shared.ruled-heading :url="$archiveUrl" link="Semua tulisan">Terbaru</x-shared.ruled-heading>
                    @foreach ($latest as $article)
                        <x-insight.entry :article="$article" />
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</section>

@if ($fields->isNotEmpty())
    <section class="j-section j-tint" aria-label="Tulisan menurut bidang hukum">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
            <div class="editorial-fields">
                @foreach ($fields as $column)
                    <div class="min-w-0">
                        <x-shared.ruled-heading :url="route('insights.index', ['bidang' => $column['field']->slug]).'#insight-archive'" link="Lihat semua">{{ $column['field']->name }}</x-shared.ruled-heading>
                        @foreach ($column['items'] as $article)
                            <x-insight.entry :article="$article" :text="false" />
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif

@if ($picks->isNotEmpty() || $popular->isNotEmpty())
    <section class="j-section">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
            <div @class(['editorial-second' => $picks->isNotEmpty() && $popular->isNotEmpty()])>
                @if ($picks->isNotEmpty())
                    <div class="min-w-0">
                        <x-shared.ruled-heading note="Berganti setiap pekan">Dari arsip</x-shared.ruled-heading>
                        @foreach ($picks as $article)
                            <x-insight.entry :article="$article" photo />
                        @endforeach
                    </div>
                @endif
                @if ($popular->isNotEmpty())
                    <x-insight.ranking :articles="$popular" />
                @endif
            </div>
        </div>
    </section>
@endif
