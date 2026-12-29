@extends('layouts.app')

@section('title', 'Riset dan Publikasi Hukum | Edulaw Project')
@section('meta_description', 'Kumpulan artikel jurnal karya tim Edulaw Project tentang hukum dan ketatanegaraan, lengkap dengan nama penulis, tahun terbit, dan format sitasi.')

@push('head')
    @php
        $publicationListSchemaItems = collect($publications->items())
            ->filter(fn ($item): bool => \App\Support\PublicContentIndexability::publication($item))
            ->map(fn ($item): array => [
                'name' => $item->title,
                'url' => route('publications.show', $item->slug),
                'image' => $item->cover_image_url,
            ])
            ->all();
    @endphp
    @if ($publicationListSchemaItems !== [])
        <x-structured-data :data="\App\Support\StructuredData::itemList($publicationListSchemaItems, 'Riset dan Publikasi Hukum')" />
    @endif
@endpush

@section('content')
@php
    use Illuminate\Pagination\AbstractPaginator;
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Str;

    $publicationPaginator = $publications ?? collect();
    $publicationItems = $publicationPaginator instanceof AbstractPaginator
        ? $publicationPaginator->getCollection()
        : collect($publicationPaginator);
    $typeCollection = collect($publicationTypes ?? $types ?? []);
    $search = $search ?? request('q');
    $selectedType = $selectedType ?? request('type');
    $totalPublications = $publicationPaginator instanceof AbstractPaginator
        ? $publicationPaginator->total()
        : $publicationItems->count();

    $publicationTypeName = fn ($publication): string => $publication?->type?->name
        ?? $publication?->publicationType?->name
        ?? $publication?->publication_type
        ?? 'Publikasi';

    $publicationTypeSlug = fn ($type): string => is_string($type)
        ? Str::slug($type)
        : ($type->slug ?? Str::slug($type->name ?? ''));

    $publicationAuthors = function ($publication): string {
        if (isset($publication->authors) && $publication->authors->count()) {
            return $publication->authors->pluck('name')->filter()->join(', ');
        }

        return $publication->author_name
            ?? $publication->source_name
            ?? 'Edulaw Project';
    };

    $publicationDate = function ($publication): string {
        if (filled($publication->publication_date_text ?? null)) {
            return $publication->publication_date_text;
        }

        if (! $publication->published_at) {
            return 'Belum diketahui';
        }

        try {
            return $publication->published_at instanceof Carbon
                ? $publication->published_at->locale('id')->translatedFormat('j F Y')
                : Carbon::parse($publication->published_at)->locale('id')->translatedFormat('j F Y');
        } catch (Throwable) {
            return (string) $publication->published_at;
        }
    };

    $publicationExcerpt = function ($publication): string {
        $text = Str::squish(strip_tags((string) ($publication->excerpt ?: ($publication->description ?? ''))));

        return $text ?: 'Publikasi Edulaw Project untuk mendukung literasi hukum, riset kebijakan, dan penguatan pengetahuan publik.';
    };

    $downloadUrl = function ($publication): ?string {
        if (! empty($publication->pdf_file)) {
            return route('publications.download', $publication->slug);
        }

        return filled($publication->external_url ?? null) ? $publication->external_url : null;
    };

    $featured = $featuredPublication ?? null;
    // Publikasi Utama sudah tampil di atas, jadi tidak diulang di daftar tanpa filter.
    $featuredHiddenFromList = $featured && blank($search) && blank($selectedType) && $publicationItems->contains(fn ($item) => $item->id !== $featured->id);
    if ($featuredHiddenFromList) {
        $publicationItems = $publicationItems->reject(fn ($item) => $item->id === $featured->id);
    }
@endphp

<div data-publication-page class="journal overflow-x-clip">
    <x-shared.primary-hero
        title="Riset & Publikasi"
        description="Kumpulan artikel jurnal karya tim Edulaw Project tentang hukum dan ketatanegaraan."
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Riset & Publikasi'],
        ]"
        :stats="[
            ['value' => number_format($totalPublications, 0, ',', '.'), 'label' => 'Dokumen Terbit'],
            ['value' => number_format($typeCollection->count(), 0, ',', '.'), 'label' => 'Jenis Publikasi'],
        ]"
        panel-label="Statistik riset dan publikasi"
    />

    @if ($featured)
        @php
            $featuredCover = app(\App\Services\PdfCoverGenerator::class)->displayCover($featured->cover_image, $featured->pdf_file, $featured->slug);
            $featuredDownloadUrl = $downloadUrl($featured);
        @endphp
        <section class="j-section" aria-labelledby="featured-publication-heading">
            <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
                <x-shared.ruled-heading>Publikasi utama</x-shared.ruled-heading>
                <article class="j-feature j-feature-poster" data-featured-publication>
                    <a href="{{ route('publications.show', $featured->slug) }}" class="j-photo j-photo-page" tabindex="-1" aria-hidden="true">
                        @if ($featuredCover)
                            <x-responsive-image :src="$featuredCover" :alt="'Sampul '.$featured->title" loading="eager" onerror="this.style.display='none';this.nextElementSibling.hidden=false" :widths="[320, 480, 640]" sizes="300px" />
                        @endif
                        <x-publications.generic-cover :hidden="(bool) $featuredCover" />
                    </a>
                    <div class="min-w-0">
                        <p class="j-kicker">{{ $publicationTypeName($featured) }}</p>
                        <h3 id="featured-publication-heading"><a href="{{ route('publications.show', $featured->slug) }}">{{ typo($featured->title) }}</a></h3>
                        <p class="j-text j-clamp">{{ $publicationExcerpt($featured) }}</p>
                        <p class="j-meta"><strong>{{ $publicationAuthors($featured) }}</strong> · <time datetime="{{ optional($featured->published_at)->toDateString() }}">{{ $publicationDate($featured) }}</time>@if ($featured->page_count) · {{ $featured->page_count }} halaman @endif</p>
                        <div class="j-actions">
                            <a href="{{ route('publications.show', $featured->slug) }}" class="channel-head-action channel-head-action-primary">Baca Publikasi</a>
                            @if ($featuredDownloadUrl)
                                <a href="{{ $featuredDownloadUrl }}" target="_blank" rel="noopener noreferrer" class="channel-head-action">Unduh Dokumen</a>
                            @endif
                        </div>
                    </div>
                </article>
            </div>
        </section>
    @endif

    <section id="publication-catalog" class="j-section scroll-mt-20" aria-labelledby="publication-catalog-heading">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
            <x-shared.ruled-heading id="publication-catalog-heading" :note="number_format($totalPublications, 0, ',', '.').' dokumen'.($featuredHiddenFromList ? ', termasuk publikasi utama' : '')">Semua publikasi</x-shared.ruled-heading>

            <form method="GET" action="{{ route('publications.index') }}#publication-catalog" class="j-filter" style="--filters: 1" role="search">
                <input type="search" name="q" value="{{ $search }}" placeholder="Cari judul, topik, atau kata kunci" aria-label="Cari publikasi">
                <select name="type" aria-label="Jenis publikasi">
                    <option value="">Semua Jenis</option>
                    @foreach ($typeCollection as $type)
                        <option value="{{ $publicationTypeSlug($type) }}" @selected($selectedType === $publicationTypeSlug($type))>{{ is_string($type) ? $type : ($type->name ?? '') }}</option>
                    @endforeach
                </select>
                <button type="submit">Terapkan</button>
            </form>
            @if (filled($search) || filled($selectedType))
                <a href="{{ route('publications.index') }}#publication-catalog" class="j-link">Atur Ulang</a>
            @endif

            <div class="j-rows j-list">
                @forelse ($publicationItems as $publication)
                    @php
                        $coverImage = app(\App\Services\PdfCoverGenerator::class)->displayCover($publication->cover_image, $publication->pdf_file, $publication->slug);
                    @endphp
                    <article class="j-row" data-repository-card>
                        <a href="{{ route('publications.show', $publication->slug) }}" class="j-photo j-photo-page" tabindex="-1" aria-hidden="true">
                            @if ($coverImage)
                                <x-responsive-image :src="$coverImage" :alt="'Sampul '.$publication->title" loading="lazy" onerror="this.style.display='none';this.nextElementSibling.hidden=false" :widths="[160, 240, 320]" sizes="96px" />
                            @endif
                            <x-publications.generic-cover :hidden="(bool) $coverImage" />
                        </a>
                        <div class="min-w-0">
                            <p class="j-kicker">{{ $publicationTypeName($publication) }}</p>
                            <h3><a href="{{ route('publications.show', $publication->slug) }}">{{ typo($publication->title) }}</a></h3>
                            <p class="j-meta"><strong>{{ $publicationAuthors($publication) }}</strong> · <time datetime="{{ optional($publication->published_at)->toDateString() }}">{{ $publicationDate($publication) }}</time></p>
                        </div>
                    </article>
                @empty
                    <div class="j-empty">
                        <h3>Publikasi belum ditemukan</h3>
                        <p class="j-text">Coba gunakan kata kunci lain atau pilih jenis publikasi berbeda.</p>
                    </div>
                @endforelse
            </div>

            @if ($publicationPaginator instanceof AbstractPaginator && $publicationPaginator->hasPages())
                <x-shared.pagination :paginator="$publicationPaginator" fragment="publication-catalog" label="Navigasi halaman riset dan publikasi" />
            @endif
        </div>
    </section>

    <x-shared.cta-collaboration
        eyebrow="Kolaborasi Riset"
        title="Butuh kajian, policy brief, atau publikasi hukum kolaboratif?"
        body="Edulaw Project dapat menjadi mitra penyusunan riset, publikasi, dan diseminasi pengetahuan hukum yang mudah diakses."
        primary-label="Ajukan Kolaborasi"
        :secondary-url="route('publications.index')"
        secondary-label="Jelajahi Publikasi"
    />
</div>
@endsection
