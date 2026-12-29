@extends('layouts.app')

@php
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
            <div class="editorial-archive">
                <div class="min-w-0">
                    <x-shared.ruled-heading id="category-articles-heading" :note="$insights->total() > 0 ? 'Menampilkan '.$insights->firstItem().'–'.$insights->lastItem().' dari '.$insights->total().' artikel' : null">Artikel {{ $definition['name'] }}</x-shared.ruled-heading>
                    @forelse ($insights as $article)
                        <x-insight.entry :article="$article" photo />
                    @empty
                        <div class="j-empty">
                            <h3>Artikel sedang dipersiapkan</h3>
                            <p>Kunjungi kembali kanal ini atau jelajahi kanal editorial lain yang sudah memiliki artikel terbit.</p>
                        </div>
                    @endforelse

                    @if ($insights->hasPages())
                        <x-shared.pagination :paginator="$insights" label="Navigasi halaman kategori editorial" />
                    @endif
                </div>

                <aside class="editorial-archive-aside" aria-labelledby="related-categories-heading">
                    <section>
                        <x-shared.ruled-heading id="related-categories-heading">Kanal terkait</x-shared.ruled-heading>
                        @foreach ($relatedCategories as $related)
                            <article class="entry">
                                <h3><a href="{{ $related['url'] }}">{{ $related['name'] }}</a></h3>
                                <p class="entry-meta">{{ number_format($related['article_count'], 0, ',', '.') }} artikel</p>
                                <p class="entry-text">{{ $related['seo_description'] }}</p>
                            </article>
                        @endforeach
                    </section>
                    <p><a href="{{ route('insights.index') }}" class="j-link">Semua Editorial →</a></p>
                </aside>
            </div>
        </div>
    </section>
</div>
@endsection
