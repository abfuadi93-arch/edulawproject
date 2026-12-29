@extends('layouts.app')

@php
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Str;

    $technicalValues = [
        'user',
        'admin',
        'administrator',
        'super admin',
        'role user',
        'old role',
        'old username',
        'username',
    ];

    $cleanPublicValue = function (?string $value, ?string $fallback = null) use ($technicalValues): ?string {
        $value = trim(strip_tags((string) $value));
        $normalized = Str::of($value)->lower()->squish()->toString();

        if ($value === '' || in_array($normalized, $technicalValues, true)) {
            return $fallback;
        }

        return $value;
    };

    $photoUrl = $author->photo_url;
    $publicPosition = $cleanPublicValue($author->position, 'Contributor');
    $publicInstitution = $cleanPublicValue($author->institution, 'Edulaw Project');
    $publicRole = match ($author->profile_role_key) {
        'founder', 'co_founder', 'manager', 'team' => 'Tim Edulaw',
        default => 'Tim Edulaw',
    };
    $heroBadge = $publicRole === 'Tim Edulaw' ? 'TIM EDULAW' : 'PROFIL PENULIS';
    $bio = trim(strip_tags((string) $author->bio));
    $metaDescription = Str::limit(
        $author->meta_description ?: ($bio !== '' ? $bio : collect([$publicPosition, $publicInstitution])->filter()->join(' - ')),
        180
    );
    $profileTitle = $author->seo_title ?: $author->name . ' - Profil';
    $indexReady = $isIndexable ?? \App\Support\PublicContentIndexability::author(
        $author,
        (int) ($totalInsights ?? 0),
        (int) ($totalPublications ?? 0),
    );
@endphp

@section('title', $profileTitle)
@section('meta_description', $metaDescription)
@section('canonical_url', route('profiles.show', $author->slug))
@section('robots', $indexReady ? '' : 'noindex,follow')
@section('og_type', 'profile')
@section('og_image', $photoUrl ?: asset('images/hero/hero-edulaw.jpg'))
@section('og_image_alt', 'Foto profil ' . $author->name)

@push('head')
    <x-structured-data :data="\App\Support\StructuredData::person($author)" />
    <x-structured-data :data="\App\Support\StructuredData::breadcrumbs([
        ['name' => 'Beranda', 'url' => route('home')],
        ['name' => 'Tentang dan Tim', 'url' => route('about').'#tim'],
        ['name' => $author->name, 'url' => route('profiles.show', $author->slug)],
    ])" />
@endpush

@section('content')
@php
    $initials = Str::of($author->name)
        ->explode(' ')
        ->filter()
        ->map(fn ($part) => Str::substr($part, 0, 1))
        ->take(2)
        ->implode('') ?: 'E';

    $bioParagraphs = collect(preg_split('/\R{2,}/', $bio) ?: [])
        ->map(fn ($paragraph) => trim($paragraph))
        ->filter()
        ->values();

    $joinedAt = $author->joined_at ? $author->joined_at->locale('id')->translatedFormat('F Y') : null;

    $parseTopics = function ($value) {
        if (is_array($value)) {
            return collect($value);
        }

        $value = trim((string) $value);

        if ($value === '') {
            return collect();
        }

        $decoded = json_decode($value, true);

        if (is_array($decoded)) {
            return collect($decoded);
        }

        return collect(preg_split('/[,;\n]+/', $value) ?: []);
    };

    $focusItems = $parseTopics($author->interests)
        ->map(fn ($topic) => trim(strip_tags((string) $topic)))
        ->filter()
        ->whenEmpty(fn () => collect($focusTopics ?? []))
        ->unique(fn ($topic) => Str::lower($topic))
        ->take(8)
        ->values();

    $socialLinks = collect($author->socialLinksMap());
    $profileLinks = collect([
        'Website' => $socialLinks->get('website'),
        'LinkedIn' => $socialLinks->get('linkedin'),
        'Google Scholar' => $socialLinks->get('google_scholar'),
        'ORCID' => filled($socialLinks->get('orcid'))
            ? (Str::startsWith($socialLinks->get('orcid'), ['http://', 'https://'])
                ? $socialLinks->get('orcid')
                : 'https://orcid.org/'.$socialLinks->get('orcid'))
            : null,
        'Scopus' => filled($socialLinks->get('scopus'))
            ? (Str::startsWith($socialLinks->get('scopus'), ['http://', 'https://'])
                ? $socialLinks->get('scopus')
                : 'https://www.scopus.com/authid/detail.uri?authorId='.urlencode($socialLinks->get('scopus')))
            : null,
        'Instagram' => $socialLinks->get('instagram'),
        'Twitter / X' => $socialLinks->get('twitter'),
        'YouTube' => $socialLinks->get('youtube'),
        'ResearchGate' => $socialLinks->get('researchgate'),
    ])->filter();

    $publishedDate = function ($date): string {
        if (! $date) {
            return 'Belum dijadwalkan';
        }

        try {
            return $date instanceof Carbon
                ? $date->locale('id')->translatedFormat('j F Y')
                : Carbon::parse($date)->locale('id')->translatedFormat('j F Y');
        } catch (\Throwable $e) {
            return (string) $date;
        }
    };

    $excerpt = fn ($value): string => Str::limit(Str::squish(strip_tags((string) $value)), 260, '…', true);
@endphp

<div class="journal profile-page overflow-x-clip">
    <header class="channel-head profile-head" data-channel-head>
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
            <nav class="channel-head-crumbs" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Beranda</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('about') }}#tim">Tim</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">{{ $author->name }}</span>
            </nav>

            <div class="channel-head-row">
                <div class="profile-head-photo">
                    @if ($photoUrl)
                        <x-responsive-image :src="$photoUrl" :alt="'Foto profil '.$author->name" loading="eager" fetchpriority="high" :widths="[160, 240, 320]" sizes="112px" />
                    @else
                        <span aria-hidden="true">{{ $initials }}</span>
                    @endif
                </div>
                <div class="min-w-0">
                    <h1>{{ $author->name }}</h1>
                    <p class="channel-head-text">{{ collect([$author->title, $publicPosition, $publicInstitution])->filter()->unique()->join(' · ') }}</p>
                </div>
                @if ($totalInsights + $totalPublications > 0)
                    <dl class="channel-head-stats" aria-label="Statistik profil">
                        @if ($totalInsights > 0)<div><dt>Tulisan</dt><dd>{{ $totalInsights }}</dd></div>@endif
                        @if ($totalPublications > 0)<div><dt>Publikasi</dt><dd>{{ $totalPublications }}</dd></div>@endif
                    </dl>
                @endif
            </div>
        </div>
    </header>

    <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8 j-detail">
        <div class="j-detail-main">
            @if ($bioParagraphs->isNotEmpty())
                <section>
                    <x-shared.ruled-heading>Tentang {{ $author->name }}</x-shared.ruled-heading>
                    <div class="edulaw-readable j-body">
                        @foreach ($bioParagraphs as $paragraph)
                            <p>{{ $paragraph }}</p>
                        @endforeach
                    </div>
                </section>
            @endif

            <section id="tulisan">
                <x-shared.ruled-heading :url="$totalInsights > 0 ? route('insights.index', ['author' => $author->slug, 'archive' => 'latest']).'#insight-archive' : null" link="Lihat semua tulisan">Tulisan terbaru</x-shared.ruled-heading>
                @if ($insights->isNotEmpty())
                    <div class="j-rows j-single">
                        @foreach ($insights as $insight)
                            <article class="j-row j-row-wide">
                                <a href="{{ route('insights.show', $insight->slug) }}" class="j-photo" tabindex="-1" aria-hidden="true">
                                    @if ($insight->cover_image_url)
                                        <x-responsive-image :src="$insight->cover_image_url" :alt="'Sampul '.$insight->title" loading="lazy" :widths="[240, 320, 480]" sizes="180px" />
                                    @endif
                                </a>
                                <div class="min-w-0">
                                    <p class="j-kicker">{{ $insight->display_type }}</p>
                                    <h3><a href="{{ route('insights.show', $insight->slug) }}">{{ typo($insight->title) }}</a></h3>
                                    @if ($loop->first)<p class="j-text j-clamp">{{ typo($excerpt($insight->excerpt ?: $insight->content)) }}</p>@endif
                                    <p class="j-meta">{{ collect([$publishedDate($insight->published_at), $insight->article_format?->label(), $insight->reading_time ? $insight->reading_time.' menit baca' : null])->filter()->join(' · ') }}</p>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <p class="j-text" style="margin-top: 0"><strong>Belum ada tulisan.</strong> Editorial yang ditulis oleh {{ $author->name }} akan tampil di sini.</p>
                @endif
            </section>

            @if ($publications->isNotEmpty())
                <section id="publikasi">
                    <x-shared.ruled-heading :note="$totalPublications.' publikasi'">Publikasi</x-shared.ruled-heading>
                    <div class="j-rows j-single">
                        @foreach ($publications as $publication)
                            <article class="j-row j-row-text">
                                <div class="min-w-0">
                                    <p class="j-kicker">{{ $publication->type?->name ?: 'Publikasi' }}</p>
                                    <h3><a href="{{ route('publications.show', $publication->slug) }}">{{ typo($publication->title) }}</a></h3>
                                    <p class="j-meta">{{ $publishedDate($publication->published_at) }}{{ $publication->page_count ? ' · '.$publication->page_count.' halaman' : '' }}</p>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        <aside class="j-detail-aside j-detail-first">
            <section>
                <x-shared.ruled-heading>Informasi singkat</x-shared.ruled-heading>
                <dl class="j-facts">
                    @foreach (array_filter(['Posisi' => $publicPosition, 'Institusi' => $publicInstitution, 'Lokasi' => $author->location, 'Bergabung sejak' => $joinedAt, 'Peran' => $publicRole]) as $label => $value)
                        <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                    @endforeach
                    @foreach ($profileLinks as $label => $url)
                        <div><dt>{{ $label }}</dt><dd><a href="{{ $url }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $label }} {{ $author->name }} (membuka tab baru)">Buka profil</a></dd></div>
                    @endforeach
                </dl>
            </section>
            @if ($focusItems->isNotEmpty())
                <section>
                    <x-shared.ruled-heading>Fokus kajian</x-shared.ruled-heading>
                    <div class="profile-chip-list">
                        @foreach ($focusItems as $topic)
                            <span class="profile-chip">{{ $topic }}</span>
                        @endforeach
                    </div>
                </section>
            @endif
        </aside>
    </div>
</div>
@endsection
