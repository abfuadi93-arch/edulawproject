@extends('layouts.app')

@section('title', 'Program Edukasi Hukum | Edulaw Project')
@section('meta_description', 'Temukan program edukasi, diskusi, pelatihan, dan kegiatan hukum Edulaw Project untuk memperluas pengetahuan serta partisipasi publik.')

@push('head')
    @php
        $programListSchemaItems = collect([$featuredProgram])
            ->concat($activePrograms)
            ->concat($archivePrograms)
            ->filter()
            ->unique('id')
            ->filter(fn ($item): bool => \App\Support\PublicContentIndexability::program($item))
            ->map(fn ($item): array => [
                'name' => $item->display_title,
                'url' => route('programs.show', $item->slug),
                'image' => $item->hero_image_url,
            ])
            ->values()
            ->all();
    @endphp
    @if ($programListSchemaItems !== [])
        <x-structured-data :data="\App\Support\StructuredData::itemList($programListSchemaItems, 'Program Edukasi Hukum')" />
    @endif
@endpush

@section('content')
@php

    $collaborationUrl = \Illuminate\Support\Facades\Route::has('collaboration.index')
        ? route('collaboration.index')
        : url('/kolaborasi');

    $opportunitiesUrl = \Illuminate\Support\Facades\Route::has('opportunities.index')
        ? route('opportunities.index')
        : url('/opportunities');
@endphp

<div class="journal">
    <x-program.hero
        :stats="$stats"
    />

    <x-program.featured :program="$featuredProgram" />

    <section class="j-section" aria-labelledby="program-active-title">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
            <x-program.active-grid
                :programs="$activePrograms"
                :total="$activeTotal"
                :has-active="$hasActivePrograms"
                :archive-url="route('programs.archive')"
                :opportunities-url="$opportunitiesUrl"
            >
                <x-program.filters
                    :status-options="$statusOptions"
                    :category-options="$filterCategories"
                    :format-options="$formatOptions"
                    :level-options="$levelOptions"
                    :selected-statuses="$selectedStatuses"
                    :selected-categories="$selectedCategories"
                    :selected-formats="$selectedFormats"
                    :selected-levels="$selectedLevels"
                    :search="$activeSearch"
                    :selected-sort="$selectedSort"
                />
            </x-program.active-grid>
        </div>
    </section>

    <section id="program-arsip" class="j-section" aria-labelledby="program-archive-title">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
            <x-shared.ruled-heading id="program-archive-title" :url="route('programs.archive')" link="Semua Arsip">Program terdahulu</x-shared.ruled-heading>
            @if ($archivePrograms->isNotEmpty())
                <div class="j-cards j-cards-posters">
                    @foreach ($archivePrograms as $program)
                        <x-program.archive-card :program="$program" />
                    @endforeach
                </div>
            @else
                <p class="j-empty">Dokumentasi program selesai akan tampil di sini.</p>
            @endif
        </div>
    </section>

    <x-shared.cta-section
        eyebrow="Kolaborasi Program"
        title="Bangun program literasi hukum bersama Edulaw Project."
        body="Kami membuka ruang kerja sama untuk kelas, diskusi publik, pelatihan, riset, dan pengembangan kapasitas hukum."
        :primary-url="$collaborationUrl"
        primary-label="Ajukan Kerja Sama"
        :secondary-url="$opportunitiesUrl"
        secondary-label="Lihat Peluang"
    />
</div>
@endsection
