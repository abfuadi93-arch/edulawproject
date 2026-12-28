@props([
    'legalFields',
    'search' => '',
    'selectedTag' => null,
    'selectedField' => null,
    'selectedType' => null,
    'featuredOnly' => false,
    'selectedSort' => 'latest',
])

<form method="GET" action="{{ route('insights.index') }}#insight-archive" class="editorial-filter" role="search">
    <input type="hidden" name="archive" value="latest">
    @if (filled($selectedTag))<input type="hidden" name="tag" value="{{ $selectedTag }}">@endif
    @if ($featuredOnly)<input type="hidden" name="featured" value="1">@endif

    <input type="search" name="q" value="{{ $search }}" placeholder="Cari judul, isu, atau putusan" aria-label="Cari tulisan">
    <select name="bidang" aria-label="Bidang hukum">
        <option value="">Semua bidang</option>
        @foreach ($legalFields as $field)
            <option value="{{ $field->slug }}" @selected($selectedField === $field->slug)>{{ $field->name }}</option>
        @endforeach
    </select>
    <select name="jenis" aria-label="Jenis tulisan">
        <option value="">Semua jenis</option>
        @foreach (\App\Enums\ArticleType::options() as $value => $label)
            <option value="{{ $value }}" @selected($selectedType === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <select name="sort" aria-label="Urutan">
        <option value="latest" @selected($selectedSort === 'latest')>Terbaru</option>
        <option value="oldest" @selected($selectedSort === 'oldest')>Terlama</option>
        <option value="title" @selected($selectedSort === 'title')>Judul A–Z</option>
    </select>
    <button type="submit">Terapkan</button>
</form>
