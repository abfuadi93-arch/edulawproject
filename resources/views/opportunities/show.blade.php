@extends('layouts.app')

@php
    use Illuminate\Support\Str;

    $detailUrl = route('opportunities.show', $opportunity->slug);
    $posterImages = collect($opportunity->poster_urls)->filter()->values();
    $summary = (Str::squish(strip_tags($opportunity->seo_description ?: $opportunity->excerpt ?: $opportunity->description ?: '')));
    $excerpt = Str::squish(strip_tags((string) $opportunity->excerpt));
    $description = trim((string) $opportunity->getRawOriginal('description'));
    $descriptionIsHtml = Str::contains($description, ['<p', '<br', '<ul', '<ol', '<div', '<h2', '<h3']);
    $descriptionParagraphs = collect(preg_split('/\R{2,}/', $description) ?: [])->map(fn ($paragraph) => trim($paragraph))->filter();
    $officialUrl = $opportunity->external_url;
    $optionalLinks = collect($opportunity->optional_links);
    $ogImage = edulaw_file_url($opportunity->og_image ?: ($opportunity->poster_paths[0] ?? null), 'images/hero/hero-edulaw.jpg');
    $detailRows = collect([
        ['label' => 'Status', 'value' => $opportunity->display_status],
        ['label' => 'Batas akhir', 'value' => $opportunity->deadline_display],
        ['label' => 'Format', 'value' => $opportunity->display_format],
        ['label' => 'Lokasi', 'value' => $opportunity->location ?: 'Fleksibel'],
        ['label' => 'Penyelenggara', 'value' => $opportunity->organizer],
        ['label' => 'Jenis', 'value' => $opportunity->display_type],
        ['label' => 'Kurasi', 'value' => $opportunity->featured ? 'Pilihan Edulaw' : null],
    ])->filter(fn (array $row): bool => filled($row['value']));
    $eligibilityItems = collect($opportunity->eligibility ?? [])
        ->map(fn ($item) => is_array($item) ? ($item['item'] ?? $item['text'] ?? $item['value'] ?? null) : $item)
        ->map(fn ($item) => trim(strip_tags((string) $item)))->filter()->values();
    $benefitItems = collect($opportunity->benefits ?? [])
        ->map(fn ($item) => is_array($item) ? ($item['item'] ?? $item['text'] ?? $item['value'] ?? null) : $item)
        ->map(fn ($item) => trim(strip_tags((string) $item)))->filter()->values();
@endphp

@section('title', $opportunity->seo_title ?: $opportunity->title)
@section('meta_description', $summary ?: 'Informasi peluang pengembangan hukum dari Edulaw Project.')
@section('canonical_url', $detailUrl)
@section('og_type', 'article')
@section('og_image', $ogImage)
@section('og_image_alt', $opportunity->title)

@push('head')
    <x-structured-data :data="\App\Support\StructuredData::breadcrumbs([
        ['name' => 'Beranda', 'url' => route('home')],
        ['name' => 'Peluang', 'url' => route('opportunities.index')],
        ['name' => $opportunity->title, 'url' => $detailUrl],
    ])" />
@endpush

@section('content')
<div class="journal overflow-x-clip">
    <x-shared.primary-hero
        :title="$opportunity->title"
        :kicker="$opportunity->display_type.($opportunity->featured ? ' · Pilihan Edulaw' : '')"
        :description="$opportunity->organizer"
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Peluang', 'url' => route('opportunities.index')],
            ['label' => 'Detail Peluang'],
        ]"
    />

    <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8 j-detail">
        <div class="j-detail-main">
            @if ($excerpt !== '')
                <section aria-labelledby="opportunity-summary-heading">
                    <x-shared.ruled-heading id="opportunity-summary-heading">Ringkasan</x-shared.ruled-heading>
                    <p class="j-body">{{ $excerpt }}</p>
                </section>
            @endif

            @if ($description !== '')
                <section>
                    <x-shared.ruled-heading>Tentang peluang</x-shared.ruled-heading>
                    <div class="edulaw-readable j-body">
                        @if ($descriptionIsHtml)
                            {!! \App\Support\SafeHtml::clean($description) !!}
                        @else
                            @foreach ($descriptionParagraphs as $paragraph)<p>{{ $paragraph }}</p>@endforeach
                        @endif
                    </div>
                </section>
            @endif

            @if ($eligibilityItems->isNotEmpty() || $benefitItems->isNotEmpty())
                <div @class(['grid gap-10', 'md:grid-cols-2' => $eligibilityItems->isNotEmpty() && $benefitItems->isNotEmpty()])>
                    @foreach ([['Syarat', $eligibilityItems], ['Manfaat', $benefitItems]] as [$heading, $items])
                        @if ($items->isNotEmpty())
                            <section>
                                <x-shared.ruled-heading>{{ $heading }}</x-shared.ruled-heading>
                                <ul class="j-bullets">
                                    @foreach ($items as $item)
                                        <li>{{ $item }}</li>
                                    @endforeach
                                </ul>
                            </section>
                        @endif
                    @endforeach
                </div>
            @endif

            @if ($posterImages->isNotEmpty())
                <section aria-label="Poster {{ $opportunity->title }}" aria-roledescription="carousel" tabindex="0" data-opportunity-poster-slider>
                    <x-shared.ruled-heading>Poster</x-shared.ruled-heading>
                    <div class="j-frame j-poster">
                        @foreach ($posterImages as $index => $image)
                            <figure data-poster-slide @if ($index !== 0) hidden @endif aria-label="Poster {{ $index + 1 }} dari {{ $posterImages->count() }}">
                                <x-responsive-image :src="$image" :alt="'Poster '.($index + 1).' — '.$opportunity->title" loading="lazy" decoding="async" :widths="[480, 640, 960, 1280]" sizes="(min-width: 1024px) 760px, 100vw" />
                            </figure>
                        @endforeach

                        @if ($posterImages->count() > 1)
                            <div class="pointer-events-none absolute inset-x-0 top-1/2 flex -translate-y-1/2 justify-between px-3 sm:px-5">
                                <button type="button" data-poster-previous class="pointer-events-auto grid size-11 place-items-center rounded-full bg-brand-navy/90 text-2xl font-bold text-white" aria-label="Poster sebelumnya">‹</button>
                                <button type="button" data-poster-next class="pointer-events-auto grid size-11 place-items-center rounded-full bg-brand-navy/90 text-2xl font-bold text-white" aria-label="Poster berikutnya">›</button>
                            </div>
                            <div class="absolute bottom-4 right-4 rounded-full bg-brand-navy/90 px-3 py-1.5 text-xs font-bold text-white">
                                <span data-poster-counter>01</span> / {{ str_pad((string) $posterImages->count(), 2, '0', STR_PAD_LEFT) }}
                            </div>
                        @endif
                    </div>
                    @if ($posterImages->count() > 1)
                        <div class="flex justify-center gap-2 p-4" aria-label="Pilih poster">
                            @foreach ($posterImages as $index => $image)
                                <button type="button" data-poster-dot="{{ $index }}" @if ($index === 0) aria-current="true" @endif class="h-2.5 {{ $index === 0 ? 'w-8 bg-brand-navy' : 'w-2.5 bg-slate-300 hover:bg-slate-400' }} rounded-full transition-all" aria-label="Tampilkan poster {{ $index + 1 }}"></button>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endif
        </div>

        <aside class="j-detail-aside j-detail-first" aria-label="Detail dan tautan peluang">
            <section>
                <x-shared.ruled-heading>Detail peluang</x-shared.ruled-heading>
                <dl class="j-facts">
                    @foreach ($detailRows as $row)
                        <div><dt>{{ $row['label'] }}</dt><dd>{{ $row['value'] }}</dd></div>
                    @endforeach
                </dl>
                <div class="j-stack mt-5">
                    @if ($officialUrl)
                        <a href="{{ $officialUrl }}" target="_blank" rel="noopener noreferrer" class="channel-head-action channel-head-action-primary">Informasi Resmi ↗</a>
                    @endif
                    @foreach ($optionalLinks as $link)
                        <a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer" class="channel-head-action">{{ $link['label'] }} ↗</a>
                    @endforeach
                </div>
            </section>
            <section class="max-lg:hidden">
                <x-shared.ruled-heading>Bagikan</x-shared.ruled-heading>
                <x-share-buttons :title="$opportunity->title" :url="$detailUrl" :description="$summary" label="" class="mt-4 justify-start" />
            </section>
        </aside>
    </div>

    @if ($relatedOpportunities->isNotEmpty())
        <section class="j-section" style="padding-top: 0">
            <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
                <x-shared.ruled-heading :url="route('opportunities.index')" link="Semua Peluang">Peluang terkait</x-shared.ruled-heading>
                <div class="j-points" style="--points: 3">
                    @foreach ($relatedOpportunities as $related)
                        <article class="j-card">
                            <a href="{{ route('opportunities.show', $related->slug) }}">
                                <p class="j-kicker">{{ $related->display_type }}</p>
                                <h3>{{ typo($related->title) }}</h3>
                                <p class="j-due">{{ $related->deadline_display }}</p>
                            </a>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</div>
@endsection
