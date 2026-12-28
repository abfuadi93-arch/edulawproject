@props([
    'statusOptions' => [],
    'categoryOptions' => [],
    'formatOptions' => [],
    'levelOptions' => [],
    'selectedStatuses' => [],
    'selectedCategories' => [],
    'selectedFormats' => [],
    'selectedLevels' => [],
    'search' => '',
    'selectedSort' => 'terdekat',
    'selectedView' => 'grid',
])

@php
    $indexUrl = Route::has('programs.index') ? route('programs.index') : url('/program');
    $selectedStatus = collect($selectedStatuses)->first();
    $selectedCategory = collect($selectedCategories)->first();
    $selectedFormat = collect($selectedFormats)->first();
    $selectedLevel = collect($selectedLevels)->first();
@endphp

<form action="{{ $indexUrl }}" method="GET" class="j-filter" style="--filters: 5" data-program-filter-bar role="search">
    <input type="search" name="q" value="{{ $search }}" placeholder="Cari program" aria-label="Cari program">
    @foreach ([
        ['status', 'Semua status', $statusOptions, $selectedStatus, 'Status program'],
        ['category', 'Semua kategori', $categoryOptions, $selectedCategory, 'Kategori program'],
        ['format', 'Semua format', $formatOptions, $selectedFormat, 'Format program'],
        ['level', 'Semua level', $levelOptions, $selectedLevel, 'Level program'],
    ] as [$name, $all, $options, $selected, $label])
        <select name="{{ $name }}" aria-label="{{ $label }}">
            <option value="">{{ $all }}</option>
            @foreach ($options as $option)
                <option value="{{ $option['value'] }}" @selected($selected === $option['value'])>{{ $option['label'] }} ({{ $option['count'] ?? 0 }})</option>
            @endforeach
        </select>
    @endforeach
    <select name="sort" aria-label="Urutkan program">
        @foreach (['terdekat' => 'Terdekat', 'terbaru' => 'Terbaru', 'nama' => 'Nama A–Z'] as $value => $label)
            <option value="{{ $value }}" @selected($selectedSort === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <button type="submit">Terapkan</button>
</form>
@if (filled($search) || $selectedStatus || $selectedCategory || $selectedFormat || $selectedLevel)
    <p class="j-meta"><a href="{{ $indexUrl }}" class="j-link">Atur ulang</a></p>
@endif
