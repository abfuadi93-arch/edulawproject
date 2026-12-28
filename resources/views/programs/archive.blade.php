@extends('layouts.app')

@section('title', 'Arsip Program Hukum | Edulaw Project')
@section('meta_description', 'Telusuri dokumentasi program, diskusi, pelatihan, dan kegiatan hukum yang telah diselenggarakan Edulaw Project untuk publik.')

@push('head')
    @php
        $archiveListSchemaItems = collect($archivePrograms->items())
            ->filter(fn ($item): bool => \App\Support\PublicContentIndexability::program($item))
            ->map(fn ($item): array => [
                'name' => $item->display_title,
                'url' => route('programs.show', $item->slug),
                'image' => $item->hero_image_url,
            ])
            ->all();
    @endphp
    @if ($archiveListSchemaItems !== [])
        <x-structured-data :data="\App\Support\StructuredData::itemList($archiveListSchemaItems, 'Arsip Program Hukum')" />
    @endif
@endpush

@section('content')
@php
    $programUrl = \Illuminate\Support\Facades\Route::has('programs.index') ? route('programs.index') : url('/program');
    $archiveUrl = \Illuminate\Support\Facades\Route::has('programs.archive') ? route('programs.archive') : url('/program/archive');
    $items = $archivePrograms instanceof \Illuminate\Pagination\AbstractPaginator ? $archivePrograms->getCollection() : collect($archivePrograms);
@endphp

<div class="journal">
    <x-shared.primary-hero
        title="Arsip Program Edulaw"
        description="Dokumentasi seluruh program yang telah selesai."
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => '/'],
            ['label' => 'Program', 'url' => '/program'],
            ['label' => 'Arsip Program'],
        ]"
    />

    <section id="program-archive" class="j-section scroll-mt-20" aria-label="Arsip program">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
            <form action="{{ $archiveUrl }}" method="GET" class="j-filter" role="search">
                <input type="search" name="archive_q" value="{{ $archiveSearch }}" placeholder="Cari arsip" aria-label="Cari arsip">
                <select name="archive_category" aria-label="Kategori program">
                    <option value="">Semua Kategori</option>
                    @foreach ($programCategories as $category)
                        <option value="{{ $category->slug }}" @selected($archiveCategory === $category->slug)>{{ $category->name }}</option>
                    @endforeach
                </select>
                <select name="archive_year" aria-label="Tahun">
                    <option value="">Semua Tahun</option>
                    @foreach ($archiveYears as $year)
                        <option value="{{ $year }}" @selected((string) $archiveYear === (string) $year)>{{ $year }}</option>
                    @endforeach
                </select>
                <button type="submit">Terapkan</button>
            </form>

            @if ($items->isNotEmpty())
                <div class="j-cards j-cards-posters j-cards-4 j-list">
                    @foreach ($items as $program)
                        <x-program.archive-card :program="$program" />
                    @endforeach
                </div>
            @else
                <p class="j-empty">Arsip belum ditemukan. Coba gunakan kata kunci, kategori, atau tahun yang berbeda.</p>
            @endif

            @if ($archivePrograms instanceof \Illuminate\Pagination\AbstractPaginator && $archivePrograms->hasPages())
                <x-shared.pagination :paginator="$archivePrograms" fragment="program-archive" label="Navigasi halaman arsip program" />
            @endif
        </div>
    </section>
</div>
@endsection
