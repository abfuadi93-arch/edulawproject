@extends('layouts.app')

@php
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Str;

    $currentPage = $insights->currentPage();
    $pageSuffix = $currentPage > 1 ? " - Halaman {$currentPage}" : '';
    $pageTitle = $definition['seo_title'].$pageSuffix;
    $pageDescription = $definition['seo_description'].($currentPage > 1 ? " Halaman {$currentPage}." : '');
    $categoryArticleCount = (int) ($category?->published_insights_count ?? 0);
    $indexReady = $isIndexable ?? $insights->total() > 0;
    $itemListSchemaItems = collect($insights->items())
        ->filter(fn ($item): bool => \App\Support\PublicContentQuality::insight($item))
        ->map(fn ($item): array => [
            'name' => $item->title,
            'url' => route('insights.show', $item->slug),
            'image' => filled($item->cover_image) ? $item->cover_image_url : null,
        ])
        ->all();
@endphp

@section('title', $pageTitle)
@section('meta_description', $pageDescription)
@section('canonical_url', $canonicalUrl)
@section('robots', $indexReady ? '' : 'noindex,follow')

@push('head')
    @if ($previousPageUrl)
        <link rel="prev" href="{{ $previousPageUrl }}">
    @endif
    @if ($nextPageUrl)
        <link rel="next" href="{{ $nextPageUrl }}">
    @endif
    <x-structured-data :data="\App\Support\StructuredData::breadcrumbs([
        ['name' => 'Beranda', 'url' => route('home')],
        ['name' => 'Editorial', 'url' => route('insights.index')],
        ['name' => $definition['name'], 'url' => route('insights.categories.show', $categorySlug)],
    ])" />
    @if ($itemListSchemaItems !== [])
        <x-structured-data :data="\App\Support\StructuredData::itemList($itemListSchemaItems, $definition['name'])" />
    @endif
@endpush

@section('content')
<div class="journal overflow-x-clip">
    <x-shared.primary-hero
        :title="$definition['title']"
        :description="$definition['seo_description']"
        :stats="[
            ['value' => number_format($categoryArticleCount, 0, ',', '.'), 'label' => 'Artikel terbit'],
        ]"
        panel-label="Statistik kanal"
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Editorial', 'url' => route('insights.index')],
            ['label' => $definition['name']],
        ]"
    />

    <section id="insight-archive" aria-labelledby="category-articles-heading" class="j-section">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
            <x-shared.ruled-heading id="category-articles-heading" :note="$insights->total() > 0 ? 'Menampilkan '.$insights->firstItem().'–'.$insights->lastItem().' dari '.$insights->total().' artikel' : null">Artikel {{ $definition['name'] }}</x-shared.ruled-heading>
            @if ($insights->isNotEmpty())
                <div class="j-cards">
                    @foreach ($insights as $article)
                        <article class="j-card">
                            <a href="{{ route('insights.show', $article->slug) }}">
                                <div class="j-photo">
                                    @if (filled($article->cover_image) && edulaw_file_exists($article->cover_image))
                                        <x-responsive-image :src="$article->cover_image_url" :alt="$article->title" loading="lazy" :widths="[320, 480, 640]" sizes="(min-width: 1024px) 400px, (min-width: 640px) 50vw, 100vw" />
                                    @endif
                                </div>
                                <p class="j-kicker">{{ $definition['name'] }}</p>
                                <h3>{{ $article->title }}</h3>
                                @if (filled($article->excerpt))<p class="j-text j-clamp">{{ strip_tags($article->excerpt) }}</p>@endif
                                <p class="j-meta">{{ collect([Carbon::parse($article->published_at)->locale('id')->translatedFormat('d F Y'), $article->article_format?->label(), $article->reading_time ? $article->reading_time.' menit baca' : null])->filter()->join(' · ') }}</p>
                            </a>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="j-empty">
                    <h3>Artikel sedang dipersiapkan</h3>
                    <p>Kunjungi kembali kanal ini atau jelajahi kanal editorial lain yang sudah memiliki artikel terbit.</p>
                </div>
            @endif

            @if ($insights->hasPages())
                <div class="mt-12 border-t border-slate-200 pt-8">
                    <x-shared.pagination :paginator="$insights" label="Navigasi halaman kategori editorial" />
                </div>
            @endif
        </div>
    </section>

    <section aria-labelledby="related-categories-heading" class="j-section j-tint">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
            <x-shared.ruled-heading id="related-categories-heading">Kanal terkait</x-shared.ruled-heading>
            <div class="j-points" style="--points: 3">
                @foreach ($relatedCategories as $related)
                    <article>
                        <h3><a href="{{ $related['url'] }}" class="hover:underline">{{ $related['name'] }}</a></h3>
                        <p class="j-text">{{ $related['seo_description'] }}</p>
                        <p class="j-meta">{{ number_format($related['article_count'], 0, ',', '.') }} artikel</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
</div>
@endsection
