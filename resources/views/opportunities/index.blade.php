@extends('layouts.app')

@section('title', 'Peluang Hukum dan Pengembangan | Edulaw Project')
@section('meta_description', 'Temukan beasiswa, magang, fellowship, kompetisi, call for papers, dan peluang pengembangan hukum yang masih terbuka melalui Edulaw Project.')
@section('canonical_url', route('opportunities.index'))

@push('head')
    @php
        $schemaItems = collect([$featuredOpportunity])
            ->merge($opportunities->items())
            ->filter()
            ->unique('id')
            ->map(fn ($item): array => [
                'name' => $item->title,
                'url' => route('opportunities.show', $item->slug),
                'image' => $item->poster_url,
            ])
            ->values()
            ->all();
    @endphp
    @if ($schemaItems !== [])
        <x-structured-data :data="\App\Support\StructuredData::itemList($schemaItems, 'Peluang Hukum dan Pengembangan')" />
    @endif
@endpush

@section('content')
@php
    $typeLabels = \App\Support\OpportunityCategory::options();
    $deadlineLabels = [
        '7_days' => '7 hari ke depan',
        '30_days' => '30 hari ke depan',
        'month' => 'Bulan ini',
        'all' => 'Semua deadline',
    ];
    $formatLabels = ['online' => 'Online', 'offline' => 'Offline', 'hybrid' => 'Hybrid'];
    $sortLabels = [
        'deadline' => 'Batas Akhir Terdekat',
        'deadline_desc' => 'Batas Akhir Terjauh',
        'latest' => 'Terbaru',
    ];
    $indexUrl = route('opportunities.index');
    $queryFor = function (array $changes = [], array $remove = []) use ($indexUrl): string {
        $parameters = request()->except(array_merge(['page'], $remove));

        foreach ($changes as $key => $value) {
            if ($value === null || $value === '') {
                unset($parameters[$key]);
            } else {
                $parameters[$key] = $value;
            }
        }

        return $parameters === [] ? $indexUrl : route('opportunities.index', $parameters);
    };
    $hasAdvancedFilters = $filters['status'] === 'closed'
        || filled($filters['deadline'])
        || filled($filters['location']);
    $hasActiveFilters = filled($filters['q'])
        || filled($filters['type'])
        || filled($filters['format'])
        || $hasAdvancedFilters;
    $activeFilterCount = collect([
        $filters['status'] === 'closed' ? $filters['status'] : null,
        $filters['deadline'],
        $filters['location'],
    ])->filter()->count();
    $resultsTitle = $filters['status'] === 'closed'
        ? 'Peluang yang Sudah Ditutup'
        : 'Peluang yang Masih Dibuka';
@endphp

<div class="journal overflow-x-clip">
    <x-shared.primary-hero
        title="Peluang"
        description="Temukan beasiswa, magang, fellowship, kompetisi, call for papers, dan peluang pengembangan di bidang hukum."
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Peluang'],
        ]"
        :stats="collect([
            ['value' => number_format($statistics['total']), 'label' => 'Total Peluang'],
            ['value' => number_format($statistics['open']), 'label' => 'Masih Dibuka'],
            $statistics['nearest_deadline'] ? ['value' => $statistics['nearest_deadline'], 'label' => 'Batas Akhir Terdekat'] : null,
        ])->filter()->values()->all()"
        panel-label="Statistik Peluang"
    />

    @if ($featuredOpportunity)
        <section class="j-section" aria-labelledby="featured-opportunity-title">
            <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
                <x-shared.ruled-heading>Pilihan Edulaw</x-shared.ruled-heading>
                <x-opportunities.featured-card :opportunity="$featuredOpportunity" />
            </div>
        </section>
    @endif

    <section id="opportunity-finder" class="j-section scroll-mt-20" aria-labelledby="opportunity-results-title" data-opportunity-filters>
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
            <x-shared.ruled-heading id="opportunity-results-title" :note="number_format($opportunities->total()).' kesempatan ditemukan'.($featuredOpportunity && ! $hasActiveFilters ? ', di luar Pilihan Edulaw' : '')">{{ $resultsTitle }}</x-shared.ruled-heading>

            <form method="GET" action="{{ $indexUrl }}#opportunity-finder" class="j-filter" style="--filters: 3" role="search">
                @if ($filters['type'])
                    <input type="hidden" name="type" value="{{ $filters['type'] }}">
                @endif
                <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Cari beasiswa, magang, kompetisi" aria-label="Cari peluang">
                <select name="format" aria-label="Format peluang">
                    <option value="">Semua Format</option>
                    @foreach ($availableFormats as $format)
                        <option value="{{ $format }}" @selected($filters['format'] === $format)>{{ $formatLabels[$format] ?? Illuminate\Support\Str::headline($format) }}</option>
                    @endforeach
                </select>
                <select name="sort" aria-label="Urutkan peluang">
                    @foreach ($sortLabels as $value => $label)
                        <option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="button" style="width: 100%" data-opportunity-filters-toggle aria-expanded="{{ $hasAdvancedFilters ? 'true' : 'false' }}" aria-controls="opportunity-advanced-filters">Filter Lanjutan{{ $activeFilterCount > 0 ? ' ('.$activeFilterCount.')' : '' }}</button>
                <button type="submit">Terapkan</button>

                <div id="opportunity-advanced-filters" class="j-filter-more" data-opportunity-filters-panel @if (! $hasAdvancedFilters) hidden @endif>
                    <label>
                        <span>Status</span>
                        <select name="status">
                            <option value="open" @selected($filters['status'] === 'open')>Masih Dibuka</option>
                            <option value="closed" @selected($filters['status'] === 'closed')>Sudah Ditutup</option>
                        </select>
                    </label>
                    <label>
                        <span>Batas akhir</span>
                        <select name="deadline">
                            <option value="">Semua batas akhir</option>
                            @foreach ($deadlineLabels as $value => $label)
                                @continue($value === 'all')
                                <option value="{{ $value }}" @selected($filters['deadline'] === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        <span>Lokasi</span>
                        <select name="location">
                            <option value="">Semua lokasi</option>
                            @foreach ($availableLocations as $location)
                                <option value="{{ $location }}" @selected($filters['location'] === $location)>{{ $location }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
            </form>

            <nav class="j-tabs" aria-label="Jenis peluang">
                <a href="{{ $queryFor([], ['type']) }}#opportunity-finder" @if (blank($filters['type'])) aria-current="true" @endif>Semua</a>
                @foreach ($availableTypes as $type)
                    <a href="{{ $queryFor(['type' => $type]) }}#opportunity-finder" @if ($filters['type'] === $type) aria-current="true" @endif>{{ $typeLabels[$type] ?? Illuminate\Support\Str::headline($type) }}</a>
                @endforeach
            </nav>
            @if ($hasActiveFilters)
                <a href="{{ $indexUrl }}#opportunity-finder" class="j-link">Hapus semua filter</a>
            @endif

            @if ($opportunities->isNotEmpty())
                <div class="j-rows j-list">
                    @foreach ($opportunities as $opportunity)
                        <x-opportunities.card :opportunity="$opportunity" />
                    @endforeach
                </div>
                <x-shared.pagination :paginator="$opportunities" fragment="opportunity-finder" label="Navigasi halaman peluang" />
            @else
                <div class="j-empty">
                    <h3>Belum ada peluang yang sesuai</h3>
                    <p class="j-text">{{ $hasActiveFilters ? 'Coba ubah kata kunci atau filter untuk memperluas hasil pencarian.' : 'Belum ada peluang yang tersedia untuk daftar ini saat ini.' }}</p>
                </div>
            @endif
        </div>
    </section>

    <x-shared.cta-section
        heading-id="opportunity-contribution-heading"
        eyebrow="Bagikan Peluang"
        title="Punya informasi peluang yang relevan?"
        body="Organisasi, kampus, komunitas, dan mitra dapat mengirimkan informasi beasiswa, kompetisi, karier, magang, fellowship, atau call for papers."
        :primary-url="route('collaboration.index')"
        primary-label="Kirim Informasi Peluang"
        :secondary-url="route('contact.index')"
        secondary-label="Hubungi Edulaw"
    />
</div>
@endsection
