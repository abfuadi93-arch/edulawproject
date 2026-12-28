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

@push('styles')
<style>
    .profile-page {
        --profile-navy: #102a4c;
        --profile-navy-deep: #081b33;
        --profile-paper: #f6f8fb;
        --profile-white: #ffffff;
        --profile-gold: #d99a25;
        --profile-gold-text: #8a5a0f;
        --profile-muted: #526175;
        background: var(--profile-paper);
        color: var(--profile-navy);
    }

    .profile-shell {
        margin-inline: auto;
        max-width: 80rem;
        padding-inline: 1.25rem;
        width: 100%;
    }

    .profile-section {
        padding-block: 3rem 4.25rem;
    }

    .profile-layout {
        display: grid;
        gap: 1.75rem;
        grid-template-columns: 292px minmax(0, 1fr);
    }

    .profile-card {
        background: var(--profile-white);
        border: 1px solid rgba(16, 42, 76, .12);
        border-radius: 1.25rem;
        box-shadow: 0 14px 36px rgba(16, 42, 76, .06);
    }

    .profile-sidebar {
        align-self: start;
        display: grid;
        gap: 1rem;
        position: sticky;
        top: 6.5rem;
    }

    .profile-card__pad {
        padding: 1.35rem;
    }

    .profile-kicker {
        color: var(--profile-gold-text);
        font-size: .6875rem;
        font-weight: 900;
        letter-spacing: .14em;
        text-transform: uppercase;
    }

    .profile-heading {
        color: var(--profile-navy);
        font-size: clamp(1.55rem, 2vw, 2rem);
        font-weight: 900;
        letter-spacing: 0;
        line-height: 1.1;
    }

    .profile-copy {
        color: var(--profile-muted);
        font-size: 1rem;
        line-height: 1.65;
    }

    .profile-info-list {
        display: grid;
        gap: 1rem;
        margin-top: 1.15rem;
    }

    .profile-info-list dt {
        color: var(--profile-muted);
        font-size: .6875rem;
        font-weight: 900;
        letter-spacing: .12em;
        text-transform: uppercase;
    }

    .profile-info-list dd {
        color: var(--profile-navy);
        font-size: .875rem;
        font-weight: 700;
        line-height: 1.45;
        margin-top: .25rem;
    }

    .profile-chip-list {
        display: flex;
        flex-wrap: wrap;
        gap: .55rem;
        margin-top: .85rem;
    }

    .profile-chip {
        border: 1px solid rgba(217, 154, 37, .3);
        border-radius: 999px;
        color: var(--profile-navy);
        display: inline-flex;
        font-size: .75rem;
        font-weight: 700;
        line-height: 1;
        padding: .52rem .72rem;
    }

    .profile-main {
        display: grid;
        gap: 1.75rem;
        min-width: 0;
    }

    .profile-section-head {
        align-items: end;
        display: flex;
        gap: 1rem;
        justify-content: space-between;
        margin-bottom: 1.1rem;
    }

    .profile-section-link {
        color: var(--profile-gold-text);
        flex: none;
        font-size: .875rem;
        font-weight: 900;
        white-space: nowrap;
    }

    .profile-featured-article,
    .profile-compact-row,
    .profile-publication-card {
        border: 1px solid rgba(16, 42, 76, .12);
        border-radius: 1.15rem;
        color: inherit;
        min-width: 0;
        overflow: hidden;
        transition: border-color .2s ease, box-shadow .2s ease, transform .2s ease;
    }

    .profile-featured-article:hover,
    .profile-compact-row:hover,
    .profile-publication-card:hover {
        border-color: rgba(16, 42, 76, .28);
        box-shadow: 0 18px 44px rgba(16, 42, 76, .08);
        transform: translateY(-2px);
    }

    .profile-featured-article {
        display: grid;
        grid-template-columns: minmax(190px, 240px) minmax(0, 1fr);
    }

    .profile-article-media {
        background: linear-gradient(135deg, var(--profile-navy), var(--profile-gold));
        overflow: hidden;
    }

    .profile-article-media img {
        display: block;
        height: 100%;
        object-fit: cover;
        width: 100%;
    }

    .profile-featured-article .profile-article-media {
        min-height: 190px;
    }

    .profile-featured-body {
        padding: 1.15rem;
    }

    .profile-card-meta {
        color: var(--profile-gold-text);
        font-size: .6875rem;
        font-weight: 900;
        letter-spacing: .12em;
        text-transform: uppercase;
    }

    .profile-card-title {
        color: var(--profile-navy);
        font-size: 1.125rem;
        font-weight: 900;
        letter-spacing: 0;
        line-height: 1.25;
        margin-top: .45rem;
    }

    .profile-card-desc {
        color: var(--profile-muted);
        display: -webkit-box;
        font-size: .875rem;
        -webkit-box-orient: vertical;


        line-height: 1.65;
        margin-top: .7rem;
        overflow: hidden;
    }

    .profile-card-foot {
        align-items: center;
        color: var(--profile-muted);
        display: flex;
        flex-wrap: wrap;
        font-size: .75rem;
        font-weight: 700;
        gap: .45rem;
        margin-top: .9rem;
    }

    .profile-compact-list {
        display: grid;
        gap: .72rem;
        margin-top: 1rem;
    }

    .profile-subhead {
        color: var(--profile-muted);
        font-size: .6875rem;
        font-weight: 900;
        letter-spacing: .12em;
        margin-bottom: .1rem;
        text-transform: uppercase;
    }

    .profile-compact-row {
        align-items: center;
        display: grid;
        gap: .85rem;
        grid-template-columns: 96px minmax(0, 1fr);
        padding: .62rem;
    }

    .profile-compact-thumb {
        aspect-ratio: 6 / 5;
        border-radius: .82rem;
    }

    .profile-compact-title {
        color: var(--profile-navy);
        display: -webkit-box;
        font-size: 1rem;
        font-weight: 900;
        -webkit-box-orient: vertical;


        letter-spacing: 0;
        line-height: 1.28;
        overflow: hidden;
    }

    .profile-publication-list {
        display: grid;
        gap: .75rem;
    }

    .profile-publication-card {
        align-items: center;
        display: flex;
        gap: 1rem;
        justify-content: space-between;
        padding: 1rem;
    }

    .profile-publication-card__body {
        min-width: 0;
    }

    .profile-publication-link {
        align-items: center;
        border: 1px solid rgba(217, 154, 37, .34);
        border-radius: 999px;
        color: var(--profile-gold-text);
        display: inline-flex;
        flex: none;
        font-size: .75rem;
        font-weight: 900;
        min-height: 2.2rem;
        padding-inline: .85rem;
    }

    .profile-empty {
        align-items: center;
        border: 1px dashed rgba(16, 42, 76, .22);
        border-radius: 1.15rem;
        color: var(--profile-muted);
        display: grid;
        gap: .7rem;
        justify-items: center;
        padding: 1.35rem;
        text-align: center;
    }

    .profile-empty__icon {
        align-items: center;
        background: rgba(217, 154, 37, .12);
        border: 1px solid rgba(217, 154, 37, .22);
        border-radius: 999px;
        color: var(--profile-gold-text);
        display: flex;
        height: 3rem;
        justify-content: center;
        width: 3rem;
    }

    .profile-empty strong {
        color: var(--profile-navy);
        font-size: 1rem;
        font-weight: 900;
    }

    .profile-empty p {
        font-size: .875rem;
        line-height: 1.65;
        max-width: 520px;
    }

    @media (min-width: 640px) {
        .profile-shell { padding-inline: 1.5rem; }
    }

    @media (min-width: 1024px) {
        .profile-shell { padding-inline: 2rem; }
    }

    @media (max-width: 900px) {
        .profile-layout {
            grid-template-columns: 1fr;
        }

        .profile-sidebar {
            position: static;
        }
    }

    @media (max-width: 720px) {
        .profile-section {
            padding-block: 2.1rem 3rem;
        }

        .profile-card__pad {
            padding: 1.05rem;
        }

        .profile-section-head {
            align-items: start;
            flex-direction: column;
            margin-bottom: .9rem;
        }

        .profile-featured-article {
            grid-template-columns: 1fr;
        }

        .profile-featured-article .profile-article-media {
            aspect-ratio: 16 / 10;
            min-height: 0;
        }

        .profile-compact-row {
            grid-template-columns: 82px minmax(0, 1fr);
        }

        .profile-publication-card {
            align-items: stretch;
            flex-direction: column;
        }

        .profile-publication-link {
            justify-content: center;
            width: 100%;
        }
    }
</style>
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
                ? $date->locale('id')->translatedFormat('d F Y')
                : Carbon::parse($date)->locale('id')->translatedFormat('d F Y');
        } catch (\Throwable $e) {
            return (string) $date;
        }
    };

    $excerpt = fn ($value, int $limit = 150): string => (trim(strip_tags((string) $value)));
@endphp

<div class="profile-page">
    <header class="channel-head profile-head" data-channel-head>
        <div class="profile-shell">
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
                <dl class="channel-head-stats" aria-label="Statistik profil">
                    <div><dt>Tulisan</dt><dd>{{ $totalInsights }}</dd></div>
                    <div><dt>Publikasi</dt><dd>{{ $totalPublications }}</dd></div>
                </dl>
            </div>
        </div>
    </header>

    <section class="profile-section">
        <div class="profile-shell profile-layout">
            <aside class="profile-sidebar">
                <div class="profile-card profile-card__pad">
                    <p class="profile-kicker">Informasi Singkat</p>

                    <dl class="profile-info-list">
                        <div>
                            <dt>Posisi</dt>
                            <dd>{{ $publicPosition }}</dd>
                        </div>
                        <div>
                            <dt>Institusi</dt>
                            <dd>{{ $publicInstitution }}</dd>
                        </div>
                        @if ($author->location)
                            <div>
                                <dt>Lokasi</dt>
                                <dd>{{ $author->location }}</dd>
                            </div>
                        @endif
                        @if ($joinedAt)
                            <div>
                                <dt>Bergabung sejak</dt>
                                <dd>{{ $joinedAt }}</dd>
                            </div>
                        @endif
                        <div>
                            <dt>Peran</dt>
                            <dd>{{ $publicRole }}</dd>
                        </div>
                    </dl>
                </div>

                @if ($profileLinks->isNotEmpty())
                    <div class="profile-card profile-card__pad">
                        <p class="profile-kicker">Tautan</p>
                        <dl class="profile-info-list">
                            @foreach ($profileLinks as $label => $url)
                                <div>
                                    <dt>{{ $label }}</dt>
                                    <dd><a href="{{ $url }}" target="_blank" rel="noopener noreferrer">Buka profil</a></dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                @endif

                @if ($focusItems->isNotEmpty())
                    <div class="profile-card profile-card__pad">
                        <p class="profile-kicker">Fokus Kajian</p>
                        <div class="profile-chip-list">
                            @foreach ($focusItems as $topic)
                                <span class="profile-chip">{{ $topic }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </aside>

            <div class="profile-main">
                @if ($bioParagraphs->isNotEmpty())
                    <section class="profile-card profile-card__pad">
                        <p class="profile-kicker">Biografi</p>
                        <h2 class="profile-heading mt-2">Tentang {{ $author->name }}</h2>
                        <div class="edulaw-readable profile-copy mt-5">
                            @foreach ($bioParagraphs as $paragraph)
                                <p>{{ $paragraph }}</p>
                            @endforeach
                        </div>
                    </section>
                @endif

                <section id="tulisan" class="profile-card profile-card__pad">
                    <div class="profile-section-head">
                        <div>
                            <p class="profile-kicker">Tulisan</p>
                            <h2 class="profile-heading mt-2">Tulisan Terbaru oleh {{ $author->name }}</h2>
                        </div>

                        @if ($totalInsights > 0)
                            <a class="profile-section-link" href="{{ route('insights.index', ['author' => $author->slug, 'archive' => 'latest']) }}#insight-archive">
                                Lihat semua tulisan &rarr;
                            </a>
                        @endif
                    </div>

                    @if ($insights->isNotEmpty())
                        @php
                            $featuredInsight = $insights->first();
                            $otherInsights = $insights->skip(1)->values();
                        @endphp

                        <a href="{{ route('insights.show', $featuredInsight->slug) }}" class="profile-featured-article">
                            <div class="profile-article-media">
                                @if ($featuredInsight->cover_image_url)
                                    <x-responsive-image :src="$featuredInsight->cover_image_url" :alt="'Sampul '.$featuredInsight->title" :widths="[480, 640, 960]" sizes="(min-width: 1024px) 500px, 100vw" />
                                @endif
                            </div>
                            <div class="profile-featured-body">
                                <p class="profile-card-meta">{{ $featuredInsight->display_type }}</p>
                                <h3 class="type-role-card profile-card-title">{{ $featuredInsight->title }}</h3>
                                <p class="profile-card-desc">{{ $excerpt($featuredInsight->excerpt ?: $featuredInsight->content, 165) }}</p>
                                <div class="profile-card-foot">
                                    <span>{{ $publishedDate($featuredInsight->published_at) }}</span>
                                    <span aria-hidden="true">&middot;</span>
                                    @if ($featuredInsight->article_format)<span>{{ $featuredInsight->article_format->label() }}</span>@endif
                                    <span>{{ $featuredInsight->reading_time ? $featuredInsight->reading_time.' menit baca' : 'Editorial' }}</span>
                                </div>
                            </div>
                        </a>

                        @if ($otherInsights->isNotEmpty())
                            <div class="profile-compact-list">
                                <p class="profile-subhead">Tulisan lainnya</p>

                                @foreach ($otherInsights as $insight)
                                    <a href="{{ route('insights.show', $insight->slug) }}" class="profile-compact-row">
                                        <div class="profile-article-media profile-compact-thumb">
                                            @if ($insight->cover_image_url)
                                                <x-responsive-image :src="$insight->cover_image_url" :alt="'Sampul '.$insight->title" :widths="[240, 320, 480]" sizes="240px" />
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <h3 class="type-role-compact profile-compact-title">{{ $insight->title }}</h3>
                                            <div class="profile-card-foot">
                                                <span>{{ $insight->display_type }}</span>
                                                <span aria-hidden="true">&middot;</span>
                                                <span>{{ $publishedDate($insight->published_at) }}</span>
                                                <span aria-hidden="true">&middot;</span>
                                                @if ($insight->article_format)<span>{{ $insight->article_format->label() }}</span>@endif
                                                <span>{{ $insight->reading_time ? $insight->reading_time.' menit baca' : 'Editorial' }}</span>
                                            </div>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    @else
                        <div class="profile-empty">
                            <span class="profile-empty__icon" aria-hidden="true">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none">
                                    <path d="M7 4h7l3 3v13H7V4Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                                    <path d="M14 4v4h4M9.5 12h5M9.5 15.5h5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                                </svg>
                            </span>
                            <strong>Belum ada tulisan</strong>
                            <p>Editorial yang ditulis oleh {{ $author->name }} akan tampil di sini.</p>
                        </div>
                    @endif
                </section>

                @if ($publications->isNotEmpty())
                <section id="publikasi" class="profile-card profile-card__pad">
                    <div class="profile-section-head">
                        <div>
                            <p class="profile-kicker">Publikasi</p>
                            <h2 class="profile-heading mt-2">Publikasi oleh {{ $author->name }}</h2>
                        </div>

                        @if ($totalPublications > 0)
                            <span class="profile-section-link">{{ $totalPublications }} publikasi</span>
                        @endif
                    </div>

                        <div class="profile-publication-list">
                            @foreach ($publications as $publication)
                                <article class="profile-publication-card">
                                    <div class="profile-publication-card__body">
                                        <p class="profile-card-meta">{{ $publication->type?->name ?: 'Publikasi' }}</p>
                                        <h3 class="type-role-card profile-card-title">{{ $publication->title }}</h3>
                                        <div class="profile-card-foot">
                                            <span>{{ $publishedDate($publication->published_at) }}</span>
                                            @if ($publication->page_count)
                                                <span aria-hidden="true">&middot;</span>
                                                <span>{{ $publication->page_count }} halaman</span>
                                            @endif
                                        </div>
                                    </div>
                                    <a href="{{ route('publications.show', $publication->slug) }}" class="profile-publication-link">
                                        Detail
                                    </a>
                                </article>
                            @endforeach
                        </div>
                </section>
                @endif
            </div>
        </div>
    </section>
</div>
@endsection
