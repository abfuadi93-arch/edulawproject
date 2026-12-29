@extends('layouts.app')

@section('title', 'Editorial dan Analisis Hukum | Edulaw Project')
@section('meta_description', 'Baca insight dan analisis hukum mengenai regulasi, kebijakan publik, tata kelola, teknologi hukum, serta isu aktual yang relevan bagi masyarakat.')

@push('head')
    @php
        $insightListSchemaItems = ($lead ? collect([$lead])->concat($latestInsights)->concat($fieldColumns->pluck('article'))->unique('id') : collect($insights->items()))
            ->filter(fn ($item): bool => \App\Support\PublicContentQuality::insight($item))
            ->map(fn ($item): array => [
                'name' => $item->title,
                'url' => route('insights.show', $item->slug),
                'image' => filled($item->cover_image) ? $item->cover_image_url : null,
            ])
            ->all();
    @endphp
    @if ($insightListSchemaItems !== [])
        <x-structured-data :data="\App\Support\StructuredData::itemList($insightListSchemaItems, 'Editorial dan Analisis Hukum')" />
    @endif
@endpush

@section('content')
@php
    $latestArchiveUrl = route('insights.index', ['archive' => 'latest']).'#insight-archive';
    $activeFilters = collect([
        filled($search) ? '“'.$search.'”' : null,
        $selectedField?->name,
        $selectedType?->label(),
        filled($selectedTag) ? ($selectedTagName ?? $selectedTag) : null,
        $selectedAuthorName ?? null,
    ])->filter();
@endphp

<div class="journal overflow-x-clip">
    <x-insight.editorial-hero
        :article-count="$publishedEditorialCount ?? 0"
        :category-count="$editorialCategoryCount ?? 0"
    />

    @if ($lead)
        <x-insight.front :lead="$lead" :latest="$latestInsights" :fields="$fieldColumns" :picks="$archivePicks" :popular="$popularInsights" />

        <section id="insight-archive" class="j-section scroll-mt-20">
            <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
                <x-shared.ruled-heading :url="$latestArchiveUrl" :link="'Buka arsip, '.$publishedEditorialCount.' tulisan'">Semua tulisan</x-shared.ruled-heading>
                <x-insight.filter :legal-fields="$legalFields" />
                <dl class="editorial-index">
                    @if ($legalFields->isNotEmpty())
                        <div>
                            <dt>Bidang hukum</dt>
                            <dd>
                                @foreach ($legalFields as $field)
                                    <a href="{{ route('insights.index', ['bidang' => $field->slug]) }}#insight-archive">{{ $field->name }} <span>{{ $field->published_insights_count }}</span></a>
                                @endforeach
                            </dd>
                        </div>
                    @endif
                    @if ($topics->isNotEmpty())
                        <div>
                            <dt>Topik</dt>
                            <dd>
                                @foreach ($topics as $topic)
                                    <a href="{{ route('insights.index', ['tag' => $topic->slug]) }}#insight-archive">{{ $topic->name }} <span>{{ $topic->published_insights_count }}</span></a>
                                @endforeach
                            </dd>
                        </div>
                    @endif
                </dl>
            </div>
        </section>
    @else
        <section id="insight-archive" class="j-section scroll-mt-20">
            <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
                <div class="editorial-archive">
                    <div class="min-w-0">
                        <h2 class="j-heading">
                            <span>{{ $featuredOnly ? 'Pilihan editor' : ($isFiltered ? 'Hasil penelusuran' : 'Semua tulisan') }}</span>
                            <small>
                                {{ $insights->total() }} tulisan{{ $activeFilters->map(fn ($label) => ' · '.$label)->join('') }}
                                @if ($isFiltered) · <a href="{{ $latestArchiveUrl }}">Atur ulang</a>@endif
                            </small>
                        </h2>

                        <x-insight.filter
                            :legal-fields="$legalFields"
                            :selected-tag="$selectedTag"
                            :selected-field="$selectedField?->slug"
                            :selected-type="$selectedType?->value"
                            :search="$search"
                            :featured-only="$featuredOnly"
                            :selected-sort="$selectedSort"
                        />

                        <div class="mt-7">
                            @forelse ($insights as $article)
                                <x-insight.entry :article="$article" photo data-editorial-card />
                            @empty
                                <p class="j-text">{{ filled($search) ? 'Tidak ada tulisan yang cocok dengan pencarian “'.$search.'”.' : 'Tulisan belum ditemukan.' }}</p>
                            @endforelse
                        </div>

                        @if ($insights->hasPages())
                            <x-shared.pagination :paginator="$insights" fragment="insight-archive" />
                        @endif
                    </div>

                    <aside class="editorial-archive-aside" aria-label="Telusuri tulisan">
                        @if ($legalFields->isNotEmpty())
                            <nav aria-label="Bidang hukum">
                                <x-shared.ruled-heading>Bidang hukum</x-shared.ruled-heading>
                                <ul class="editorial-field-list">
                                    @foreach ($legalFields as $field)
                                        <li><a href="{{ route('insights.index', ['bidang' => $field->slug]) }}#insight-archive" @if ($selectedField?->is($field)) aria-current="true" @endif>{{ $field->name }} <span>{{ $field->published_insights_count }}</span></a></li>
                                    @endforeach
                                </ul>
                            </nav>
                        @endif
                        @if ($popularInsights->isNotEmpty())
                            <x-insight.ranking :articles="$popularInsights" />
                        @endif
                    </aside>
                </div>
            </div>
        </section>
    @endif

    <x-shared.cta-section
        heading-id="editorial-contribution-heading"
        eyebrow="Kontribusi Editorial"
        title="Punya gagasan hukum yang penting untuk ruang publik?"
        body="Edulaw membuka ruang bagi penulis dan mitra untuk mengembangkan artikel, analisis, serta kolaborasi pengetahuan hukum yang relevan dan dapat dipertanggungjawabkan."
        :primary-url="route('collaboration.index')"
        primary-label="Ajukan Kolaborasi"
        :secondary-url="route('about')"
        secondary-label="Tentang Editorial"
    />
</div>
@endsection
