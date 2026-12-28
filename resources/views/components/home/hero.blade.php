@props(['hero' => null, 'lead' => null])

@php
    $heroImage = $hero?->image_url ?? asset('images/hero/hero-edulaw.jpg');
    $heroAlt = $hero?->image_alt ?? 'Ruang diskusi hukum Edulaw Project';
    $heroEyebrow = $hero?->eyebrow ?? 'Equal · Educative · Embrace';
    $heroTitle = trim((string) ($hero?->title ?? 'Hukum yang Mencerahkan, Pengetahuan yang Berdampak.'));
    $heroDescription = $hero?->body ?? 'Edulaw Project menghubungkan pembelajaran hukum, analisis kebijakan, riset, dan kolaborasi publik agar pengetahuan dapat dipahami, digunakan, dan menghasilkan perubahan.';
    $heroPrimaryUrl = route('insights.index');
    $heroPrimaryLabel = 'Jelajahi Editorial';
    $heroSecondaryUrl = route('publications.index');
    $heroSecondaryLabel = 'Lihat Riset & Publikasi';

    $heroTitleParts = preg_split('/,\s*/', $heroTitle, 2) ?: [$heroTitle];
    $heroTitleLead = trim($heroTitleParts[0]).(count($heroTitleParts) > 1 ? ',' : '');
    $heroTitleAccent = trim($heroTitleParts[1] ?? '');

@endphp

<section class="home-hero relative isolate overflow-hidden bg-[#082344] text-white" data-home-hero>
    <x-responsive-image
        :src="$heroImage"
        :alt="$heroAlt"
        :widths="[768, 960, 1280, 1600]"
        sizes="100vw"
        width="1600"
        height="900"
        class="absolute inset-0 -z-20 size-full object-cover object-center lg:object-[65%_center]"
        fetchpriority="high"
        loading="eager"
    />
    <div class="absolute inset-0 -z-10 bg-[linear-gradient(90deg,rgba(5,25,51,.98)_0%,rgba(8,36,70,.94)_44%,rgba(8,34,65,.64)_72%,rgba(8,34,65,.42)_100%)]"></div>
    <div class="absolute inset-x-0 bottom-0 -z-10 h-40 bg-linear-to-t from-[#061b36] to-transparent"></div>

    <div class="section-shell home-hero-grid {{ $lead ? 'home-hero-grid-lead' : '' }}">
        <div class="home-hero-copy">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#f0c55e]">{{ $heroEyebrow }}</p>
            <h1 class="font-display font-bold tracking-[-0.035em] text-white">
                {{ $heroTitleLead }}
                @if ($heroTitleAccent)
                    <br><span class="text-[#f5c451]">{{ $heroTitleAccent }}</span>
                @endif
            </h1>
            <p class="home-hero-description text-slate-200">{{ $heroDescription }}</p>
        </div>

        @if ($lead)
            <article class="home-lead" data-home-lead>
                <a href="{{ route('insights.show', $lead->slug) }}" class="home-lead-link">
                    <div class="home-lead-media">
                        <x-home.media-fallback kind="editorial" />
                        @if ($lead->cover_image_url)
                            <x-responsive-image :src="$lead->cover_image_url" alt="Sampul {{ $lead->title }}" :widths="[240, 480, 640, 960]" sizes="(min-width: 1024px) 480px, 100vw" width="760" height="428" class="absolute inset-0 h-full w-full object-cover" loading="eager" onerror="this.remove()" />
                        @endif
                    </div>
                    <div class="home-lead-body">
                        <p class="home-card-kicker">Tulisan Terbaru</p>
                        <h2 class="home-lead-title">{{ $lead->title }}</h2>
                        <p class="home-lead-meta">{{ $lead->display_author }}@if ($lead->published_at) · {{ $lead->published_at->locale('id')->translatedFormat('d F Y') }}@endif{{ $lead->article_format ? ' · '.$lead->article_format->label() : '' }}{{ $lead->reading_time ? ' · '.$lead->reading_time.' menit baca' : '' }}</p>
                    </div>
                </a>
            </article>
        @endif

        <div class="home-hero-actions">
            <a href="{{ $heroPrimaryUrl }}" class="inline-flex min-h-12 items-center justify-center gap-3 rounded-lg bg-[#f5c451] px-6 py-3 text-sm font-bold text-[#102b50] transition duration-200 hover:bg-[#ffd36a] focus-visible:outline-white">
                {{ $heroPrimaryLabel }} <span aria-hidden="true">→</span>
            </a>
            <a href="{{ $heroSecondaryUrl }}" class="inline-flex min-h-12 items-center justify-center gap-3 rounded-lg border border-white/35 bg-[#082344]/30 px-6 py-3 text-sm font-bold text-white transition duration-200 hover:border-white/60 hover:bg-white/10 focus-visible:outline-white">
                {{ $heroSecondaryLabel }} <span aria-hidden="true">→</span>
            </a>
        </div>
    </div>
</section>
