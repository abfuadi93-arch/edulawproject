@extends('layouts.app')

@section('title', 'Editorial dan Analisis Hukum | Edulaw Project')
@section('meta_description', 'Baca insight dan analisis hukum mengenai regulasi, kebijakan publik, tata kelola, teknologi hukum, serta isu aktual yang relevan bagi masyarakat.')

@push('head')
    @php
        $insightListSchemaItems = collect([$lead])->filter()->concat($insights->items())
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
    use Illuminate\Pagination\AbstractPaginator;
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Str;

    $archiveItems = $insights instanceof AbstractPaginator ? $insights->getCollection() : collect($insights ?? []);
    $selectedCategory = $selectedCategory ?? request('category');
    $selectedTag = $selectedTag ?? request('tag');
    $search = $search ?? request('q', '');
    $featuredOnly = (bool) ($featuredOnly ?? request()->boolean('featured'));
    $selectedSort = $selectedSort ?? request('sort', 'latest');

    $categoryName = fn ($article): string => $article?->display_type ?? 'Editorial';

    $publishedDate = function ($article): string {
        if (blank($article?->published_at)) {
            return '';
        }

        try {
            return Carbon::parse($article->published_at)->locale('id')->translatedFormat('d F Y');
        } catch (Throwable) {
            return (string) $article->published_at;
        }
    };

    $readingTime = function ($article): string {
        $format = $article?->article_format ? $article->article_format->label().' · ' : '';

        if (filled($article?->reading_time)) {
            return $format.$article->reading_time.' menit baca';
        }

        $words = str_word_count(strip_tags((string) ($article?->content ?? '')));

        return $format.max(1, (int) ceil($words / 200)).' menit baca';
    };

    $authorName = function ($article): string {
        if ($article && $article->relationLoaded('authors') && $article->authors->isNotEmpty()) {
            return $article->authors
                ->sortBy(fn ($author) => $author->pivot?->author_order ?? 999)
                ->pluck('name')
                ->filter()
                ->join(', ');
        }

        return 'Edulaw Project';
    };

    $excerpt = function ($article): string {
        if (! $article) {
            return '';
        }

        $text = Str::squish(strip_tags((string) ($article->excerpt ?: $article->content)));
        $title = Str::squish(strip_tags((string) $article->title));

        if ($title !== '' && Str::startsWith(Str::lower($text), Str::lower($title))) {
            $text = ltrim(Str::substr($text, Str::length($title)), " \t\n\r\0\x0B:-–—|.");
        }

        return $text;
    };

    $latestArchiveUrl = route('insights.index', ['archive' => 'latest']).'#insight-archive';
@endphp

<div class="overflow-x-clip bg-[#f7f8fa] text-brand-ink">
    <x-insight.editorial-hero
        :article-count="$publishedEditorialCount ?? 0"
        :category-count="$editorialCategoryCount ?? 0"
    />

    @if ($lead)
        <x-insight.front
            :lead="$lead"
            :popular="$popularInsights"
            :category-name="$categoryName"
            :published-date="$publishedDate"
            :reading-time="$readingTime"
            :author-name="$authorName"
            :excerpt="$excerpt"
        />
    @endif

    <section id="insight-archive" class="editorial-archive scroll-mt-20">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
            <div class="editorial-archive-head">
                <h2>{{ $featuredOnly ? 'Pilihan editor' : ($isFiltered ? 'Hasil penelusuran' : 'Semua tulisan') }}</h2>
                <p>
                    {{ $isFiltered ? $insights->total() : ($publishedEditorialCount ?? $insights->total()) }} tulisan{{ collect([
                        filled($search) ? '“'.$search.'”' : null,
                        ($selectedField ?? null)?->name,
                        ($selectedType ?? null)?->label(),
                        filled($selectedTag) ? ($selectedTagName ?? $selectedTag) : null,
                    ])->filter()->map(fn ($label) => ' · '.$label)->join('') }}
                    @if ($isFiltered) · <a href="{{ $latestArchiveUrl }}">Atur ulang</a>@endif
                </p>
            </div>

            <x-insight.filter
                :legal-fields="$legalFields"
                :selected-tag="$selectedTag"
                :selected-field="$selectedField?->slug"
                :selected-type="$selectedType?->value"
                :search="$search"
                :featured-only="$featuredOnly"
                :selected-sort="$selectedSort"
            />

            <div class="editorial-grid">
                @forelse ($archiveItems as $article)
                    <article class="editorial-card" data-editorial-card>
                        <a href="{{ route('insights.show', $article->slug) }}">
                            <div class="editorial-photo">
                                @if (filled($article->cover_image) && edulaw_file_exists($article->cover_image))
                                    <x-responsive-image :src="$article->cover_image_url" :alt="'Sampul '.$article->title" loading="lazy" :widths="[240, 480, 640]" sizes="(min-width: 1024px) 400px, (min-width: 640px) 50vw, 112px" />
                                @endif
                            </div>
                            <div class="min-w-0">
                                <p class="editorial-kicker">{{ $categoryName($article) }}</p>
                                <h3>{{ $article->title }}</h3>
                                @if (filled($article->excerpt))<p class="editorial-card-text">{{ $article->excerpt }}</p>@endif
                                <p class="editorial-byline">{{ $authorName($article) }} · {{ $publishedDate($article) }}</p>
                            </div>
                        </a>
                    </article>
                @empty
                    <p class="col-span-full py-10 text-center text-slate-600">{{ filled($search) ? 'Tidak ada tulisan yang cocok dengan pencarian “'.$search.'”.' : 'Tulisan belum ditemukan.' }}</p>
                @endforelse
            </div>

            @if ($insights->hasPages())
                <x-shared.pagination :paginator="$insights" fragment="insight-archive" />
            @endif
        </div>
    </section>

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
