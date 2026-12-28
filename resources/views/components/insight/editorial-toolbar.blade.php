@props([
    'channels',
    'selectedCategory',
    'search',
    'featuredOnly',
    'selectedSort' => 'latest',
    'selectedView' => 'grid',
    'selectedTag' => null,
    'selectedField' => null,
    'selectedType' => null,
    'legalFields' => collect(),
])

@php
    $channels = collect($channels);
    $gridParams = array_filter([
        'archive' => 'latest',
        'q' => $search ?: null,
        'jenis' => $selectedType,
        'tag' => $selectedTag,
        'bidang' => $selectedField,
        'featured' => $featuredOnly ? 1 : null,
        'sort' => $selectedSort !== 'latest' ? $selectedSort : null,
        'view' => 'grid',
    ]);
    $listParams = array_merge($gridParams, ['view' => 'list']);
@endphp

<div class="mt-5 rounded-[13px] bg-white p-3">
    <form method="GET" action="{{ route('insights.index') }}#insight-archive" class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
        <input type="hidden" name="archive" value="latest">
        <input type="hidden" name="view" value="{{ $selectedView }}">
        @if (filled($selectedTag))
            <input type="hidden" name="tag" value="{{ $selectedTag }}">
        @endif
        @if ($featuredOnly)
            <input type="hidden" name="featured" value="1">
        @endif

        <div class="relative min-w-0">
            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m21 21-4.3-4.3M10.8 18a7.2 7.2 0 1 1 0-14.4 7.2 7.2 0 0 1 0 14.4Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            <label for="editorial-search" class="sr-only">Cari artikel editorial</label>
            <input id="editorial-search" name="q" value="{{ $search }}" type="search" placeholder="Cari judul, isu, putusan, atau kata kunci..." class="h-11 w-full rounded-lg border border-slate-200 bg-[#f8fafc] pl-10 pr-3 text-sm font-medium text-brand-ink outline-none transition placeholder:text-slate-400 focus:border-brand-navy focus:bg-white focus:ring-2 focus:ring-brand-navy/10">
        </div>

        <label class="sr-only" for="editorial-field">Bidang hukum</label>
        <select id="editorial-field" name="bidang" class="h-11 min-w-0 rounded-lg border border-slate-200 bg-[#f8fafc] px-3 text-sm font-bold text-brand-navy">
            <option value="">Semua Bidang Hukum</option>
            @foreach ($legalFields as $field)
                <option value="{{ $field->slug }}" @selected($selectedField === $field->slug)>{{ $field->name }}</option>
            @endforeach
        </select>
        <label class="sr-only" for="editorial-type">Jenis tulisan</label>
        <select id="editorial-type" name="jenis" class="h-11 min-w-0 rounded-lg border border-slate-200 bg-[#f8fafc] px-3 text-sm font-bold text-brand-navy">
            <option value="">Semua Jenis Tulisan</option>
            @foreach (\App\Enums\ArticleType::options() as $value => $label)
                <option value="{{ $value }}" @selected($selectedType === $value)>{{ $label }}</option>
            @endforeach
        </select>

        <label class="sr-only" for="editorial-sort">Urutkan editorial</label>
        <select id="editorial-sort" name="sort" class="h-11 min-w-0 rounded-lg border border-slate-200 bg-[#f8fafc] px-3 text-sm font-bold text-brand-navy outline-none focus:border-brand-navy focus:ring-2 focus:ring-brand-navy/10">
            <option value="latest" @selected($selectedSort === 'latest')>Terbaru</option>
            <option value="oldest" @selected($selectedSort === 'oldest')>Terlama</option>
            <option value="title" @selected($selectedSort === 'title')>Judul A–Z</option>
        </select>

        <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-navy px-4 text-sm font-bold text-white transition hover:bg-brand-ink">Terapkan</button>

        <div class="flex h-11 items-center rounded-lg border border-slate-200 bg-[#f8fafc] p-1" aria-label="Pilihan tampilan">
            <a href="{{ route('insights.index', $gridParams) }}#insight-archive" aria-label="Tampilan grid" aria-current="{{ $selectedView === 'grid' ? 'true' : 'false' }}" class="grid h-9 w-9 place-items-center rounded-md {{ $selectedView === 'grid' ? 'bg-brand-navy text-white' : 'text-slate-500 hover:text-brand-navy' }}">
                <svg viewBox="0 0 20 20" class="h-4 w-4" fill="currentColor" aria-hidden="true"><path d="M2.5 2.5h6v6h-6v-6Zm9 0h6v6h-6v-6Zm-9 9h6v6h-6v-6Zm9 0h6v6h-6v-6Z"/></svg>
            </a>
            <a href="{{ route('insights.index', $listParams) }}#insight-archive" aria-label="Tampilan daftar" aria-current="{{ $selectedView === 'list' ? 'true' : 'false' }}" class="grid h-9 w-9 place-items-center rounded-md {{ $selectedView === 'list' ? 'bg-brand-navy text-white' : 'text-slate-500 hover:text-brand-navy' }}">
                <svg viewBox="0 0 20 20" class="h-4 w-4" fill="currentColor" aria-hidden="true"><path d="M2.5 3.5h3v3h-3v-3Zm5 0h10v3h-10v-3Zm-5 5h3v3h-3v-3Zm5 0h10v3h-10v-3Zm-5 5h3v3h-3v-3Zm5 0h10v3h-10v-3Z"/></svg>
            </a>
        </div>
    </form>

    @if (collect($legalFields)->isNotEmpty())
        <nav aria-label="Bidang hukum" class="mt-2 flex gap-2 overflow-x-auto pb-1">
            <a href="{{ route('insights.index', array_merge($gridParams, ['bidang' => null, 'view' => $selectedView])) }}#insight-archive" @if (blank($selectedField)) aria-current="true" @endif class="inline-flex min-h-8 shrink-0 items-center rounded-full px-3 text-xs font-bold {{ blank($selectedField) ? 'bg-brand-navy text-white' : 'bg-slate-100 text-brand-navy' }}">Semua Bidang</a>
            @foreach ($legalFields as $field)
                <a href="{{ route('insights.index', array_merge($gridParams, ['bidang' => $field->slug, 'view' => $selectedView])) }}#insight-archive" @if ($selectedField === $field->slug) aria-current="true" @endif class="inline-flex min-h-8 shrink-0 items-center rounded-full px-3 text-xs font-bold {{ $selectedField === $field->slug ? 'bg-brand-navy text-white' : 'bg-slate-100 text-brand-navy' }}">{{ $field->name }}</a>
            @endforeach
        </nav>
    @endif
</div>
