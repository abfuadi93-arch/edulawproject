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

@push('styles')
<style>
    [data-publication-page] .publication-feature-cover { position: absolute; inset: 0; width: 100%; height: 100%; object-position: center; }
    [data-publication-page] .repository-cover { min-height: calc(var(--cover-width) * 297 / 210); height: auto; align-self: stretch; }
    [data-publication-page] .publication-feature-fallback { position: absolute; inset: 0; width: 100%; height: 100%; }
    [data-publication-page] .publication-feature-fallback:not([hidden]),
    [data-publication-page] .repository-cover > span:not([hidden]) { display: block; }
    [data-publication-page] [data-repository-card] { --cover-width: 90px; min-height: calc(var(--cover-width) * 297 / 210 + 2px); align-self: start; }
    [data-publication-page] .repository-cover { width: var(--cover-width); }
    [data-publication-page] .repository-content { align-self: stretch; display: flex; flex-direction: column; padding: 8px; gap: 4px; }
    [data-publication-page] .repository-content h3 { margin: 0; font-size: 12px; line-height: 16px; display: -webkit-box; -webkit-box-orient: vertical;   overflow: hidden; }
    [data-publication-page] .repository-content > div:first-child { flex-wrap: nowrap; overflow: hidden; }
    [data-publication-page] .repository-content > div:first-child span { padding: 2px 6px; font-size: 11px; white-space: nowrap; }
    [data-publication-page] [data-publication-card-footer] { margin-top: auto; gap: 6px; }
    [data-publication-page] [data-publication-card-footer] > a { font-size: 12px; padding: 4px 10px; white-space: nowrap; min-width: max-content; width: auto; min-height: 32px; }
    [data-publication-page] .repository-author-name { overflow: hidden; overflow-wrap: anywhere; white-space: normal; }
    [data-publication-page] [data-publication-card-footer] time { margin-top: 2px; font-size: 12px; }
    @media (min-width: 640px) {
        [data-publication-page] [data-repository-card] { --cover-width: 120px; }
        [data-publication-page] .repository-content { padding: 12px 16px; gap: 8px; }
        [data-publication-page] .repository-content h3 { font-size: 16px; line-height: 20px; }
        [data-publication-page] [data-publication-card-footer] > a { font-size: 12px; min-height: 36px; }
    }
    [data-publication-page] dl[aria-label="Statistik riset dan publikasi"] { width: 100%; max-width: 340px; justify-self: end; }
    [data-publication-page] dl[aria-label="Statistik riset dan publikasi"] > div { padding: 10px 14px; }
    [data-publication-page] .publication-avatar-fallback:not([hidden]) { display: block; }
    [data-publication-page] .publication-toolbar > input[type="search"] { width: 100%; }
    @media (max-width: 1023px) {
        [data-publication-page] dl[aria-label="Statistik riset dan publikasi"] { justify-self: start; }
    }
</style>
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
    $selectedView = request('view') === 'list' ? 'list' : 'grid';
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

    $publicationAuthorProfiles = fn ($publication) => isset($publication->authors)
        ? $publication->authors
            ->filter(fn ($author) => $author->is_active !== false)
            ->sortBy(fn ($author) => $author->pivot?->author_order ?? 999)
            ->values()
        : collect();

    $authorInitials = fn (string $name): string => Str::of($name)
        ->explode(' ')
        ->filter()
        ->map(fn ($part) => Str::substr($part, 0, 1))
        ->take(2)
        ->implode('') ?: 'E';

    $publicationDate = function ($publication): string {
        if (filled($publication->publication_date_text ?? null)) {
            return $publication->publication_date_text;
        }

        if (! $publication->published_at) {
            return 'Belum diketahui';
        }

        try {
            return $publication->published_at instanceof Carbon
                ? $publication->published_at->locale('id')->translatedFormat('d F Y')
                : Carbon::parse($publication->published_at)->locale('id')->translatedFormat('d F Y');
        } catch (Throwable) {
            return (string) $publication->published_at;
        }
    };

    $publicationExcerpt = function ($publication, int $limit = 200): string {
        $text = Str::squish(strip_tags((string) ($publication->excerpt ?: ($publication->description ?? ''))));

        return ($text ?: 'Publikasi Edulaw Project untuk mendukung literasi hukum, riset kebijakan, dan penguatan pengetahuan publik.');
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

<div data-publication-page class="overflow-x-clip bg-[#f7f8fa] text-brand-ink">
    <x-shared.primary-hero
        title="Riset & Publikasi"
        eyebrow="Kanal Riset & Publikasi"
        description="Kumpulan artikel jurnal karya tim Edulaw Project tentang hukum dan ketatanegaraan."
        :background-image="asset('images/hero/channels/publications-1600.webp')"
        background-alt="Riset dan publikasi hukum Edulaw Project"
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Riset & Publikasi'],
        ]"
        :stats="[
            ['value' => number_format($totalPublications, 0, ',', '.'), 'label' => 'Dokumen Terbit'],
            ['value' => number_format($typeCollection->count(), 0, ',', '.'), 'label' => 'Jenis Publikasi'],
        ]"
        panel-label="Statistik riset dan publikasi"
        uniform-height
    />

    @if ($featured)
        @php
            $featuredCover = app(\App\Services\PdfCoverGenerator::class)->displayCover($featured->cover_image, $featured->pdf_file, $featured->slug);
            $featuredDownloadUrl = $downloadUrl($featured);
        @endphp
        <section class="channel-section bg-white" aria-labelledby="featured-publication-heading">
            <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
                <p class="channel-feature-label"><span class="text-[#D99A25]" aria-hidden="true">★</span> Publikasi Utama</p>

                <article class="publication-feature channel-feature-card overflow-hidden rounded-[14px] border border-[#dbe2ea] bg-white" data-channel-feature-card>
                    <div class="grid h-full lg:grid-cols-[minmax(0,40fr)_minmax(0,60fr)]">
                        <div class="publication-feature-media-shell min-w-0">
                            <a href="{{ route('publications.show', $featured->slug) }}" class="publication-feature-media relative block w-full bg-slate-100 overflow-hidden focus-visible:outline-2 focus-visible:outline-offset-[-3px] focus-visible:outline-brand-navy" aria-label="Baca {{ $featured->title }}">
                                @if ($featuredCover)
                                    <x-responsive-image :src="$featuredCover" :alt="'Sampul '.$featured->title" class="publication-feature-cover object-cover object-center" loading="lazy" onerror="this.style.display='none';this.nextElementSibling.hidden=false" :widths="[320, 480, 640]" sizes="(min-width: 1024px) 280px, 240px" />
                                @endif
                                <x-publications.generic-cover :hidden="(bool) $featuredCover" class="publication-feature-fallback" />
                            </a>
                        </div>
                        <div class="flex min-w-0 flex-col justify-center channel-feature-content">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="channel-feature-badge bg-[#fff4d7] text-[#80500a]">{{ $publicationTypeName($featured) }}</span>
                                <span class="channel-feature-badge bg-emerald-50 text-emerald-700">Pilihan Riset</span>
                            </div>
                            <h2 id="featured-publication-heading" class="type-role-feature channel-feature-title">
                                <a href="{{ route('publications.show', $featured->slug) }}" class="rounded-sm transition hover:text-brand-navy focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-navy">{{ $featured->title }}</a>
                            </h2>
                            <p class="channel-feature-summary ">{{ $publicationExcerpt($featured, 280) }}</p>
                            <div class="channel-feature-meta border-y border-slate-100 py-3">
                                <dl class="grid gap-3 sm:grid-cols-2 {{ $featured->page_count ? 'lg:grid-cols-3' : '' }}">
                                    <div>
                                        <dt class="text-[11px] font-bold uppercase tracking-[0.11em] text-slate-500">Penulis</dt>
                                        <dd class="mt-1 text-sm font-bold text-brand-ink [overflow-wrap:anywhere]">{{ $publicationAuthors($featured) }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-[11px] font-bold uppercase tracking-[0.11em] text-slate-500">Tanggal Terbit</dt>
                                        <dd class="mt-1 text-sm font-bold text-brand-ink"><time datetime="{{ optional($featured->published_at)->toDateString() }}">{{ $publicationDate($featured) }}</time></dd>
                                    </div>
                                    @if ($featured->page_count)
                                        <div>
                                            <dt class="text-[11px] font-bold uppercase tracking-[0.11em] text-slate-500">Halaman</dt>
                                            <dd class="mt-1 text-sm font-bold text-brand-ink">{{ $featured->page_count }}</dd>
                                        </div>
                                    @endif
                                </dl>
                                <div class="channel-feature-actions">
                                    <a href="{{ route('publications.show', $featured->slug) }}" class="channel-feature-primary-action">Baca Publikasi <span aria-hidden="true">→</span></a>
                                    @if ($featuredDownloadUrl)
                                        <a href="{{ $featuredDownloadUrl }}" target="_blank" rel="noopener noreferrer" class="channel-feature-secondary-action">Unduh Dokumen</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </article>
            </div>
        </section>
    @endif

    <section id="publication-catalog" class="channel-section" aria-labelledby="publication-catalog-heading">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-brand-navy">Repository Publikasi</p>
                    <h2 id="publication-catalog-heading" class="mt-1 font-display text-2xl font-bold text-brand-navy sm:text-3xl">Jelajahi Riset & Publikasi</h2>
                    <p class="mt-1.5 max-w-3xl text-base leading-[1.65] text-slate-600">Temukan dokumen berdasarkan judul, topik, dan jenis publikasi yang dibutuhkan.</p>
                </div>
                <p class="text-sm font-bold text-slate-500"><strong class="text-brand-navy">{{ number_format($totalPublications, 0, ',', '.') }}</strong> dokumen tersedia{{ $featuredHiddenFromList ? ', termasuk Publikasi Utama di atas' : '' }}</p>
            </div>

            <form method="GET" action="{{ route('publications.index') }}#publication-catalog" class="publication-toolbar mt-5 grid gap-2 rounded-xl border border-slate-200 bg-white p-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_180px_auto_auto]">
                <input type="hidden" name="view" value="{{ $selectedView }}">
                <label class="sr-only" for="publication-search">Cari publikasi</label>
                <input id="publication-search" type="search" name="q" value="{{ $search }}" placeholder="Cari judul, topik, atau kata kunci..." class="h-11 min-w-0 rounded-lg border border-slate-200 bg-[#f8fafc] px-4 text-sm font-medium text-brand-ink outline-none placeholder:text-slate-400 focus:border-brand-navy focus:bg-white focus:ring-2 focus:ring-brand-navy/10">

                <label class="sr-only" for="publication-type">Jenis publikasi</label>
                <select id="publication-type" name="type" class="h-11 min-w-0 rounded-lg border border-slate-200 bg-[#f8fafc] px-3 text-sm font-bold text-brand-navy outline-none focus:border-brand-navy focus:ring-2 focus:ring-brand-navy/10">
                    <option value="">Semua Jenis</option>
                    @foreach ($typeCollection as $type)
                        @php
                            $typeName = is_string($type) ? $type : ($type->name ?? '');
                            $typeSlug = $publicationTypeSlug($type);
                        @endphp
                        <option value="{{ $typeSlug }}" @selected($selectedType === $typeSlug)>{{ $typeName }}</option>
                    @endforeach
                </select>

                <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-navy px-5 text-sm font-bold text-white transition hover:bg-brand-ink">Terapkan</button>

                <div class="flex h-11 items-center rounded-lg border border-slate-200 bg-[#f8fafc] p-1" aria-label="Pilihan tampilan publikasi">
                    <a href="{{ route('publications.index', array_filter(['q' => $search, 'type' => $selectedType, 'view' => 'grid'])) }}#publication-catalog" aria-label="Tampilan grid" aria-current="{{ $selectedView === 'grid' ? 'true' : 'false' }}" class="grid h-9 w-9 place-items-center rounded-md {{ $selectedView === 'grid' ? 'bg-brand-navy text-white' : 'text-slate-500 hover:text-brand-navy' }}">
                        <svg viewBox="0 0 20 20" class="h-4 w-4" fill="currentColor" aria-hidden="true"><path d="M2.5 2.5h6v6h-6v-6Zm9 0h6v6h-6v-6Zm-9 9h6v6h-6v-6Zm9 0h6v6h-6v-6Z"/></svg>
                    </a>
                    <a href="{{ route('publications.index', array_filter(['q' => $search, 'type' => $selectedType, 'view' => 'list'])) }}#publication-catalog" aria-label="Tampilan daftar" aria-current="{{ $selectedView === 'list' ? 'true' : 'false' }}" class="grid h-9 w-9 place-items-center rounded-md {{ $selectedView === 'list' ? 'bg-brand-navy text-white' : 'text-slate-500 hover:text-brand-navy' }}">
                        <svg viewBox="0 0 20 20" class="h-4 w-4" fill="currentColor" aria-hidden="true"><path d="M2.5 3.5h3v3h-3v-3Zm5 0h10v3h-10v-3Zm-5 5h3v3h-3v-3Zm5 0h10v3h-10v-3Zm-5 5h3v3h-3v-3Zm5 0h10v3h-10v-3Z"/></svg>
                    </a>
                </div>

                @if (filled($search) || filled($selectedType))
                    <a href="{{ route('publications.index') }}#publication-catalog" class="inline-flex h-11 items-center justify-center rounded-lg px-4 text-sm font-bold text-slate-500 transition hover:bg-slate-50 hover:text-brand-navy">Atur Ulang</a>
                @endif
            </form>

            @if ($typeCollection->isNotEmpty())
                <nav aria-label="Jenis publikasi" class="mt-3 flex flex-wrap gap-2">
                    <a href="{{ route('publications.index', array_filter(['q' => $search, 'view' => $selectedView])) }}#publication-catalog" class="inline-flex min-h-8 shrink-0 items-center rounded-full px-3 text-xs font-bold {{ blank($selectedType) ? 'bg-brand-navy text-white' : 'bg-slate-100 text-brand-navy' }}">Semua</a>
                    @foreach ($typeCollection as $type)
                        @php
                            $typeName = is_string($type) ? $type : ($type->name ?? '');
                            $typeSlug = $publicationTypeSlug($type);
                        @endphp
                        <a href="{{ route('publications.index', array_filter(['q' => $search, 'type' => $typeSlug, 'view' => $selectedView])) }}#publication-catalog" class="inline-flex min-h-8 shrink-0 items-center rounded-full px-3 text-xs font-bold {{ $selectedType === $typeSlug ? 'bg-brand-navy text-white' : 'bg-slate-100 text-brand-navy' }}">{{ $typeName }}</a>
                    @endforeach
                </nav>
            @endif

            <div class="mt-8 {{ $selectedView === 'grid' ? 'grid gap-6 lg:grid-cols-2' : 'space-y-4' }}">
                @forelse ($publicationItems as $publicationIndex => $publication)
                    @php
                        $coverImage = app(\App\Services\PdfCoverGenerator::class)->displayCover($publication->cover_image, $publication->pdf_file, $publication->slug);
                        $authorProfiles = $publicationAuthorProfiles($publication);
                    @endphp

                    <article data-repository-card class="group flex min-w-0 items-start overflow-hidden rounded-xl border border-slate-200 bg-white transition duration-200 hover:-translate-y-px hover:border-slate-300 hover:shadow-sm">
                        <a href="{{ route('publications.show', $publication->slug) }}" aria-label="Baca {{ $publication->title }}" class="repository-cover relative block w-[90px] shrink-0 self-start overflow-hidden bg-slate-100 sm:w-[120px]">
                            @if ($coverImage)
                                <x-responsive-image :src="$coverImage" :alt="'Sampul '.$publication->title" loading="lazy" class="absolute inset-0 h-full w-full object-cover object-top" onerror="this.style.display='none';this.nextElementSibling.hidden=false" :widths="[160, 240, 320]" sizes="120px" />
                            @endif
                            <x-publications.generic-cover :hidden="(bool) $coverImage" />
                        </a>
                        <div class="repository-content min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="rounded-full bg-brand-navy/8 px-2 py-1 text-[11px] font-bold uppercase tracking-wide text-brand-navy">{{ $publicationTypeName($publication) }}</span>
                                @if ($publication->featured)
                                    <span class="rounded-full bg-[#fff1c9] px-2 py-1 text-xs font-bold text-[#875b12]">Pilihan</span>
                                @endif
                            </div>
                            <h3 class="type-role-compact mt-2 text-base font-bold leading-snug text-brand-ink sm:text-lg [overflow-wrap:anywhere]">
                                <a href="{{ route('publications.show', $publication->slug) }}">{{ $publication->title }}</a>
                            </h3>
                            <div class="mt-4 grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3" data-publication-card-footer>
                                <div class="min-w-0">
                            <div class="flex items-center gap-2 text-xs font-bold text-slate-600">
                                @php $primaryAuthor = $authorProfiles->first(); @endphp
                                @if ($primaryAuthor?->photo_url)
                                    <x-responsive-image :src="$primaryAuthor->photo_url" alt="" width="24" height="24" class="size-6 shrink-0 rounded-full object-cover" loading="lazy" onerror="this.style.display='none';this.nextElementSibling.hidden=false" :widths="[64, 96]" sizes="24px" />
                                    <span hidden class="publication-avatar-fallback size-6 shrink-0 rounded-full bg-slate-100 text-center text-xs leading-6 text-brand-navy">{{ $authorInitials($publicationAuthors($publication)) }}</span>
                                @else
                                    <span class="grid size-6 shrink-0 place-items-center rounded-full bg-slate-100 text-xs font-bold text-brand-navy" aria-hidden="true">{{ $authorInitials($publicationAuthors($publication)) }}</span>
                                @endif
                                <span class="repository-author-name min-w-0" title="{{ $publicationAuthors($publication) }}">{{ $publicationAuthors($publication) }}</span>
                            </div>
                            <time class="mt-1.5 block type-role-meta text-slate-500" datetime="{{ optional($publication->published_at)->toDateString() }}">{{ $publicationDate($publication) }}</time>
                                </div>
                                <a href="{{ route('publications.show', $publication->slug) }}" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-brand-navy px-2 py-2 text-center text-xs font-bold text-white transition hover:bg-brand-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-navy">Lihat Detail</a>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full rounded-[14px] border border-dashed border-slate-300 bg-white px-6 py-10 text-center">
                        <h3 class="font-display text-xl font-bold text-brand-navy">Publikasi belum ditemukan</h3>
                        <p class="mx-auto mt-2 max-w-lg text-base leading-[1.65] text-slate-600">Coba gunakan kata kunci lain, pilih jenis publikasi berbeda, atau hapus filter untuk melihat seluruh koleksi.</p>
                        @if (filled($search) || filled($selectedType))
                            <a href="{{ route('publications.index') }}#publication-catalog" class="mt-4 inline-flex min-h-11 items-center rounded-lg bg-brand-navy px-5 text-sm font-bold text-white">Hapus Filter</a>
                        @endif
                    </div>
                @endforelse
            </div>

            @if ($publicationPaginator instanceof AbstractPaginator && $publicationPaginator->hasPages())
                <div class="mt-8 border-t border-slate-200 pt-6">
                    <x-shared.pagination :paginator="$publicationPaginator" fragment="publication-catalog" label="Navigasi halaman riset dan publikasi" />
                </div>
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
