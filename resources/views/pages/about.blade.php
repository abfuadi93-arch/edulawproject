@extends('layouts.app')

@section('title', 'Tentang Kami dan Tim | Edulaw Project')
@section('meta_description', 'Kenali visi, perjalanan, dan tim Edulaw Project yang mengembangkan literasi, riset, publikasi, serta edukasi hukum untuk kepentingan publik.')

@push('styles')
<style>
    /* Merah bata: kontras teks di atas latar terang melewati 4,5:1. */
    .about-kicker { color: #b23a2a; font-size: 12px; line-height: 1.4; }
    .about-year { color: #b23a2a; }
    .about-team-toggle { display: none; }
    @media (max-width: 639px) {
        .about-team-toggle:not([hidden]) {
            display: block; width: 100%; min-height: 44px; margin-top: 20px; padding: 10px 16px;
            border: 1px solid #cbd5e1; border-radius: 10px; background: #fff;
            color: #253b66; font-size: 14px; font-weight: 700;
        }
        .about-team-toggle:focus-visible { outline: 2px solid #d9a441; outline-offset: 3px; }
        .about-team-grid[data-collapsed] > article:nth-child(n+5) { display: none; }
    }
    .about-team-groups { display: grid; gap: 40px 16px; margin-top: 40px; }
    .about-team-group { min-width: 0; }
    @media (min-width: 1024px) {
        /* Kelompok selebar jumlah anggotanya, sehingga kelompok kecil berbagi baris. */
        .about-team-groups { grid-template-columns: repeat(8, minmax(0, 1fr)); }
        .about-team-group { grid-column: span var(--team-span); }
        .about-team-group .about-team-grid { grid-template-columns: repeat(var(--team-span), minmax(0, 1fr)); }
    }
</style>
@endpush

@push('scripts')
<script>
    // Tanpa JavaScript, seluruh anggota tetap tampil.
    document.querySelectorAll('[data-about-team-toggle]').forEach((button) => {
        const grid = document.getElementById(button.getAttribute('aria-controls'));
        const moreLabel = button.textContent;
        const setCollapsed = (collapsed) => {
            grid.toggleAttribute('data-collapsed', collapsed);
            button.setAttribute('aria-expanded', String(! collapsed));
            button.textContent = collapsed ? moreLabel : 'Tampilkan lebih sedikit';
        };
        button.hidden = false;
        setCollapsed(true);
        button.addEventListener('click', () => {
            const collapse = ! grid.hasAttribute('data-collapsed');
            setCollapsed(collapse);
            if (collapse) button.scrollIntoView({ block: 'center' });
        });
    });
</script>
@endpush

@section('content')
@php
    use Illuminate\Support\Str;

    $paragraphs = fn (?string $body) => collect(preg_split("/\R{2,}/", trim((string) $body)))
        ->map(fn ($paragraph): string => trim((string) $paragraph))
        ->filter()
        ->values();
    $lookupKey = fn (?string $name): string => Str::of((string) $name)
        ->lower()
        ->replaceMatches('/[^a-z0-9]+/i', ' ')
        ->squish()
        ->toString();
    $editorialCopy = fn (?string $value): ?string => $value === null ? null : str_replace(
        ['Insight Editorial', 'Manager Insight Editorial', 'Officer Insight', 'Legal Insight', 'Edulaw Insight'],
        ['Editorial', 'Manager Editorial', 'Officer Editorial', 'Legal Editorial', 'Edulaw Editorial'],
        $value
    );

    $stats = collect([
        ['value' => number_format($programCount, 0, ',', '.'), 'label' => 'Program & Aktivitas', 'icon' => 'calendar'],
        ['value' => $participantCount, 'label' => 'Peserta', 'icon' => 'users'],
        ['value' => number_format($insightCount, 0, ',', '.'), 'label' => 'Tulisan Terbit', 'icon' => 'book'],
        ['value' => number_format($multimediaCount, 0, ',', '.'), 'label' => 'Konten Multimedia', 'icon' => 'video'],
    ])->whereNotNull('value');
    $heroStats = $stats->take(4)->values();

    $vision = 'Menjadi wadah pengetahuan hukum yang menjunjung kesetaraan, kemanusiaan, dan kemajuan, agar setiap warga dapat memahami dan memperjuangkan haknya.';
    $missions = [
        'Menyediakan pendidikan hukum yang kontekstual, inklusif, dan mudah diakses.',
        'Mengembangkan dan menerbitkan riset serta analisis hukum yang menjawab persoalan publik.',
        'Mendorong kolaborasi lintas sektor untuk memperkuat literasi hukum publik.',
        'Memperluas akses publik terhadap pengetahuan hukum yang mendukung keadilan dan demokrasi.',
    ];

    $focusAreas = collect($aboutFocusAreas ?? [])->map(fn ($block): array => [
        'title' => $editorialCopy($block->title),
        'description' => $editorialCopy($block->body),
        'icon' => $block->icon ?: 'book',
    ]);
    if ($focusAreas->isEmpty()) {
        $focusAreas = collect([
            ['title' => 'Edukasi & Literasi Hukum', 'description' => 'Pembelajaran hukum yang kontekstual, inklusif, dan mudah dipahami publik.', 'icon' => 'book'],
            ['title' => 'Riset Kebijakan', 'description' => 'Kajian berbasis data dan bukti untuk kebijakan yang lebih baik.', 'icon' => 'chart'],
            ['title' => 'Publikasi', 'description' => 'Artikel, kajian, dan konten multimedia hukum yang terbuka bagi publik.', 'icon' => 'pen'],
            ['title' => 'Kolaborasi Publik', 'description' => 'Bekerja bersama berbagai pihak untuk perubahan sosial yang berkelanjutan.', 'icon' => 'users'],
        ]);
    }

    $timeline = collect($aboutTimeline ?? [])->map(fn ($block): array => [
        'year' => $block->eyebrow,
        'title' => $block->title,
        'description' => $editorialCopy($block->body),
    ]);
    if ($timeline->isEmpty()) {
        $timeline = collect([
            ['year' => '2021', 'title' => '1 Hari 1 Tulisan', 'description' => 'Berawal dari komunitas membaca. Artikel pilihan yang dikurasi Abdul Basid Fuadi dibaca bersama, lalu didiskusikan sebulan sekali.'],
            ['year' => '2022', 'title' => 'Mengenal Hukum dan Ilmu Hukum', 'description' => 'Kebiasaan membaca berkembang menjadi forum diskusi tentang dasar-dasar pemikiran hukum.'],
            ['year' => '2023', 'title' => 'Edulaw Project Berdiri', 'description' => 'Edulaw Project berdiri pada 23 Juni 2023, lalu diluncurkan pada 5 Agustus melalui Inspiring Lecture tentang perubahan konstitusi bersama Pan Mohamad Faiz.'],
            ['year' => '2024', 'title' => 'Diskusi Literasi Konstitusi', 'description' => 'Seri pertama DIKSI digelar pada 23 Juli 2024 dan berlanjut hingga empat seri sampai Oktober.'],
            ['year' => '2025', 'title' => 'DIKSI Menjadi Agenda Rutin', 'description' => 'Enam seri terselenggara antara Mei dan November, dari demokrasi ekonomi hingga hukum pidana baru.'],
            ['year' => '2026', 'title' => 'Dari Diskusi ke Pelatihan', 'description' => 'Edulaw memulai Pelatihan Debat dan Sidang Semu Konstitusi bersama Komunitas Pemerhati Konstitusi.'],
        ]);
    }

    $profileMap = collect($aboutProfiles ?? []);
    $organizationGroups = collect($aboutOrganizationProfilesByRole ?? $aboutProfilesByRole ?? []);
    $profileInterests = function ($profile): array {
        $interests = $profile->interests;
        if (is_string($interests)) {
            $decoded = json_decode($interests, true);
            $interests = json_last_error() === JSON_ERROR_NONE ? $decoded : preg_split('/,|\r\n|\r|\n/', $interests);
        }

        return collect(is_array($interests) ? $interests : [])
            ->flatten()
            ->map(fn ($interest): string => trim((string) $interest, " \t\n\r\0\x0B."))
            ->filter()
            ->values()
            ->all();
    };
    $profilePerson = function ($profile, ?string $fallbackRole = null) use ($editorialCopy, $profileInterests): array {
        $interests = $profileInterests($profile);
        $jobTitle = $editorialCopy($profile->position);
        $profileRole = $editorialCopy($profile->profile_type_label ?: $fallbackRole);

        return [
            'name' => $profile->name,
            'position' => $jobTitle ?: $profileRole,
            'job_title' => $jobTitle,
            'profile_role' => $profileRole,
            'organization_group' => $profile->organization_group,
            'interest_text' => collect($interests)->join(', '),
            'photo' => $profile->photo_url ?: asset('images/logo/icon-bg.png'),
            'profile' => $profile,
        ];
    };
    $withPosition = fn (array $person, string $fallback): array => array_merge($person, [
        'organization_position' => $person['job_title'] ?: $fallback,
    ]);
    $profileFor = fn (array $person) => $person['profile'] ?? $profileMap->get($lookupKey($person['name'] ?? null));

    $leaderDefinitions = [
        ['name' => 'Abdul Basid Fuadi', 'role' => 'Founder'],
        ['name' => 'Azmi Fathu Rohman', 'role' => 'Co-Founder'],
        ['name' => 'Faraz Almira Arelia', 'role' => 'Co-Founder'],
        ['name' => 'Umi Zakia Azzahro', 'role' => 'Co-Founder'],
    ];
    $leaders = collect($leaderDefinitions)->map(function (array $definition) use ($profileMap, $lookupKey, $profilePerson): array {
        $profile = $profileMap->get($lookupKey($definition['name']));
        if ($profile) {
            return array_merge($profilePerson($profile, $definition['role']), [
                'profile_role' => $definition['role'],
                'organization_position' => $definition['role'],
            ]);
        }

        return [
            'name' => $definition['name'],
            'position' => $definition['role'],
            'job_title' => null,
            'profile_role' => $definition['role'],
            'organization_position' => $definition['role'],
            'interest_text' => 'Membangun arah kelembagaan dan ekosistem pengetahuan hukum Edulaw Project.',
            'photo' => asset('images/logo/icon-bg.png'),
            'profile' => null,
        ];
    })->values();

    $roleProfiles = fn (string $role) => collect($organizationGroups->get($role, []));
    $directors = $roleProfiles('director')
        ->reject(fn ($profile): bool => $lookupKey($profile->name) === 'abdul basid fuadi')
        ->map(fn ($profile): array => $withPosition($profilePerson($profile, 'Director'), 'Director'))
        ->values();
    $managers = $roleProfiles('manager')
        ->map(fn ($profile): array => $withPosition($profilePerson($profile, 'Manager'), 'Manager'))
        ->values();
    $excludedKeys = $leaders->pluck('name')
        ->merge($managers->pluck('name'))
        ->map($lookupKey)
        ->all();
    $teamMembers = $roleProfiles('team')
        ->reject(fn ($profile): bool => in_array($lookupKey($profile->name), $excludedKeys, true))
        ->map(function ($profile) use ($profilePerson, $withPosition): array {
            $person = $profilePerson($profile, 'Contributor');

            return $withPosition($person, $person['job_title'] ?: 'Contributor');
        })
        ->values();
    $organizationGroupFor = function (array $person): string {
        $explicitGroup = \App\Models\Author::canonicalOrganizationGroup($person['organization_group'] ?? null);
        if ($explicitGroup) {
            return $explicitGroup;
        }

        $roleText = Str::lower(collect([
            $person['job_title'] ?? null,
            $person['organization_position'] ?? null,
            $person['position'] ?? null,
        ])->filter()->join(' '));

        return match (true) {
            Str::contains($roleText, ['designer', 'desainer', 'kreatif', 'creative', 'administrator']) => 'creative_operations',
            Str::contains($roleText, ['research', 'riset', 'peneliti']) => 'research_team',
            Str::contains($roleText, ['internship', 'intern', 'magang']) => 'internship_member',
            Str::contains($roleText, ['writer', 'penulis']) => 'writer',
            Str::contains($roleText, ['speaker', 'moderator', 'narasumber', 'pembicara']) => 'speaker_moderator',
            default => 'contributor',
        };
    };
    $teamGroupDefinitions = collect([
        ['key' => 'research_team', 'label' => 'Research Team'],
        ['key' => 'creative_operations', 'label' => 'Creative & Operations'],
        ['key' => 'writer', 'label' => 'Writer'],
        ['key' => 'speaker_moderator', 'label' => 'Speaker & Moderator'],
        ['key' => 'contributor', 'label' => 'Contributor'],
        ['key' => 'internship_member', 'label' => 'Internship Member'],
    ]);
    $teamGroups = $teamGroupDefinitions
        ->map(fn (array $group): array => array_merge($group, [
            'members' => $teamMembers
                ->filter(fn (array $person): bool => $organizationGroupFor($person) === $group['key'])
                ->when($group['key'] === 'research_team', fn ($members) => $members->sortBy(function (array $person): int {
                    $position = Str::lower($person['organization_position'] ?? $person['position'] ?? '');

                    return match (true) {
                        Str::contains($position, 'senior') => 0,
                        Str::contains($position, 'junior') => 1,
                        default => 2,
                    };
                }))
                ->values(),
        ]))
        ->filter(fn (array $group): bool => $group['members']->isNotEmpty())
        ->values();

    $heroParagraphs = $paragraphs($aboutHero?->body);
    $whyParagraphs = $paragraphs($aboutWhy?->body);
    $heroDescription = $heroParagraphs->first()
        ?: 'Edulaw Project adalah ruang belajar, diskusi, riset, dan kolaborasi untuk memperkuat literasi hukum publik.';
    $ctaMeta = (array) ($sharedCta?->meta ?? []);
    $ctaEyebrow = $sharedCta?->eyebrow ?? 'Kolaborasi';
    $ctaTitle = $sharedCta?->title ?? 'Bangun ruang literasi hukum bersama Edulaw Project.';
    $ctaBody = $sharedCta?->body ?? 'Kami membuka ruang kerja sama untuk edukasi, riset, publikasi, dan penguatan literasi hukum publik.';
    $ctaPrimaryUrl = $sharedCta?->resolved_url ?? route('collaboration.index');
    $ctaPrimaryLabel = $sharedCta?->url_label ?? 'Ajukan Kerja Sama';
    $ctaSecondaryUrl = \App\Support\EdulawSite::resolveUrl($ctaMeta['secondary_url'] ?? null, route('programs.index'));
    $ctaSecondaryLabel = $ctaMeta['secondary_label'] ?? 'Lihat Program';
@endphp

<div class="about-page overflow-x-clip bg-[#f7f8fa] text-brand-ink">
    <x-shared.primary-hero
        :title="$aboutHero?->title ?? 'Edulaw Project'"
        :eyebrow="$aboutHero?->eyebrow ?? 'Tentang Kami'"
        :description="$heroDescription"
        :background-image="$aboutHero?->image_url ?? 'https://images.unsplash.com/photo-1505664194779-8beaceb93744?auto=format&fit=crop&w=1800&q=85'"
        :background-alt="$aboutHero?->image_alt ?? 'Perpustakaan hukum Edulaw Project'"
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Tentang'],
        ]"
        :stats="$heroStats"
        panel-label="Dampak Edulaw Project"
        uniform-height
    />

    <section class="channel-section bg-white" aria-labelledby="why-edulaw-heading">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
            <div class="grid items-start gap-6 lg:grid-cols-2 lg:gap-8">
                <div>
                    <p class="about-kicker font-bold uppercase tracking-[0.16em]">{{ $aboutWhy?->eyebrow ?? 'Latar Belakang' }}</p>
                    <h2 id="why-edulaw-heading" class="type-role-feature channel-feature-title">{{ $aboutWhy?->title ?? 'Mengapa Edulaw Hadir?' }}</h2>
                    <div class="mt-3 space-y-3 text-sm leading-normal text-slate-600 sm:text-base sm:leading-[1.65]">
                        @forelse ($whyParagraphs as $paragraph)
                            <p>{{ $paragraph }}</p>
                        @empty
                            <p>Edulaw hadir karena persoalan hukum publik kerap kompleks dan sulit dipahami. Kesenjangan literasi hukum dapat memperlebar ketidakadilan serta melemahkan partisipasi masyarakat. Kami menjembatani kesenjangan tersebut melalui pendidikan, riset berbasis bukti, dan kolaborasi lintas sektor agar pengetahuan hukum berpihak pada kepentingan publik.</p>
                        @endforelse
                    </div>
                    <blockquote class="mt-6 border-l-4 border-brand-amber pl-5 font-display text-xl font-bold leading-snug text-brand-navy">“Pengetahuan hukum seharusnya menjadi milik semua, bukan hanya mereka yang berada di ruang kuasa.”</blockquote>
                </div>
                <div class="min-w-0">
                    <div class="rounded-xl bg-[#f7f8fa] p-4">
                        <h3 class="type-role-label text-[11px] font-bold uppercase tracking-[0.12em] text-brand-navy">Founder &amp; Co-Founder</h3>
                        <div class="about-founder-grid mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                            @foreach ($leaders as $leader)
                                <x-about.leadership-card :person="$leader" :profile="$profileFor($leader)" :role="$leader['profile_role']" mini />
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="channel-section" aria-labelledby="vision-mission-heading">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
            <p class="about-kicker font-bold uppercase tracking-[0.16em]">Visi &amp; Misi</p>
            <h2 id="vision-mission-heading" class="mt-2 font-display text-3xl font-bold text-brand-navy sm:text-4xl">Arah kerja Edulaw Project</h2>
            <div class="mt-6 grid items-stretch gap-6 lg:grid-cols-[minmax(0,9fr)_minmax(0,11fr)]">
                <article class="relative flex h-full flex-col overflow-hidden rounded-[14px] bg-brand-navy p-5 text-white sm:p-6">
                    <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-brand-amber">Visi</p>
                    <img src="{{ asset('images/logo/edulaw-logo-white.png') }}" alt="Edulaw Project" class="absolute right-5 top-5 h-7 w-auto object-contain opacity-90 sm:right-6 sm:top-6 sm:h-8" loading="lazy">
                    <h3 class="mt-8 text-balance font-display text-xl font-bold leading-snug text-white sm:text-2xl lg:my-auto lg:pt-8">{{ $vision }}</h3>
                </article>
                <article class="h-full rounded-[14px] bg-white p-5 sm:p-6">
                    <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-brand-navy">Misi</p>
                    <div class="mt-3 divide-y divide-slate-200">
                        @foreach ($missions as $mission)
                            <div class="grid grid-cols-[32px_minmax(0,1fr)] gap-3 py-3 first:pt-0 last:pb-0">
                                <span class="grid size-8 place-items-center rounded-full bg-brand-amber-soft text-xs font-bold text-brand-navy">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <p class="self-center text-base font-bold leading-[1.65] text-slate-700">{{ $mission }}</p>
                            </div>
                        @endforeach
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section class="channel-section bg-white" aria-labelledby="about-pillars-heading">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
            <p class="about-kicker font-bold uppercase tracking-[0.16em]">{{ $aboutFocusIntro?->eyebrow ?? 'Pilar Edulaw' }}</p>
            <h2 id="about-pillars-heading" class="mt-2 w-full font-display text-3xl font-bold leading-tight text-brand-navy sm:text-4xl">Edukasi, Riset, Publikasi, dan Kolaborasi</h2>
            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($focusAreas->take(4) as $item)
                    <article class="rounded-[14px] border border-slate-200 bg-white p-5">
                        <div class="flex items-center gap-3">
                            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-brand-amber-soft text-brand-navy">
                                @if ($item['icon'] === 'book')
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5v-16Z" stroke="currentColor" stroke-width="1.8"/></svg>
                                @elseif ($item['icon'] === 'chart')
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 19V5m0 14h16M8 16v-4m5 4V8m5 8v-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                                @elseif ($item['icon'] === 'pen')
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m4 20 4-1 11-11a2.8 2.8 0 0 0-4-4L4 15v5Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
                                @else
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M16 11a4 4 0 1 0-8 0M4 21a8 8 0 0 1 16 0" stroke="currentColor" stroke-width="1.8"/></svg>
                                @endif
                            </span>
                            <h3 class="min-w-0 text-lg font-bold leading-tight text-brand-navy">{{ $item['title'] }}</h3>
                        </div>
                        <p class="mt-4 text-base leading-[1.65] text-slate-600">{{ $item['description'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="channel-section" aria-labelledby="about-timeline-heading">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
            <p class="about-kicker font-bold uppercase tracking-[0.16em]">{{ $aboutTimelineIntro?->eyebrow ?? 'Perjalanan Edulaw' }}</p>
            <h2 id="about-timeline-heading" class="mt-2 font-display text-3xl font-bold text-brand-navy sm:text-4xl">{{ $aboutTimelineIntro?->title ?? 'Dari Forum Kecil Menuju Ekosistem Literasi Hukum' }}</h2>

            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($timeline->take(6) as $item)
                    <article class="relative min-w-0 overflow-hidden rounded-[13px] border border-slate-200 bg-white p-5 pl-6">
                        <span class="absolute inset-y-0 left-0 w-1 bg-brand-amber"></span>
                        <div class="flex items-center justify-between gap-4">
                            <p class="about-year text-base font-bold">{{ $item['year'] }}</p>
                            <span class="type-role-meta font-normal tabular-nums text-slate-400">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        </div>
                        <h3 class="type-role-compact mt-3 text-base font-bold leading-snug text-brand-navy">{{ $item['title'] }}</h3>
                        <p class="mt-2 text-base leading-[1.65] text-slate-600">{{ $item['description'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section id="tim" class="channel-section scroll-mt-20 bg-white" aria-labelledby="about-team-heading">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
            <p class="about-kicker font-bold uppercase tracking-[0.16em]">Tim</p>
            <h2 id="about-team-heading" class="mt-2 font-display text-3xl font-bold text-brand-navy sm:text-4xl">Penggerak Edulaw Project</h2>
            <p class="mt-2 w-full text-base leading-[1.65] text-slate-600">Orang-orang yang membangun arah institusi, mengembangkan program, serta menjaga kualitas pengetahuan hukum Edulaw.</p>

            @if ($directors->isNotEmpty() || $managers->isNotEmpty())
                <div @class(['about-leadership-grid mt-8 grid gap-4', 'lg:grid-cols-3' => $directors->isNotEmpty() && $managers->isNotEmpty()])>
                    @if ($directors->isNotEmpty())
                        <div class="flex min-w-0 flex-col">
                            <div class="flex items-center gap-4"><h3 class="type-role-label shrink-0 text-xs font-bold uppercase tracking-[0.18em] text-brand-navy">Director / Leadership</h3><span class="h-px flex-1 bg-slate-200"></span></div>
                            <div class="about-leadership-list mt-5 grid flex-1 gap-4">
                                @foreach ($directors as $director)
                                    <x-about.team-card :person="$director" :profile="$profileFor($director)" />
                                @endforeach
                            </div>
                        </div>
                    @endif
                    @if ($managers->isNotEmpty())
                        <div @class(['flex min-w-0 flex-col', 'lg:col-span-2' => $directors->isNotEmpty()])>
                            <div class="flex items-center gap-4"><h3 class="type-role-label shrink-0 text-xs font-bold uppercase tracking-[0.18em] text-brand-navy">Manager</h3><span class="h-px flex-1 bg-slate-200"></span></div>
                            <div class="about-leadership-list mt-5 grid flex-1 gap-4 lg:grid-cols-2 lg:grid-rows-2 lg:grid-flow-col">
                                @foreach ($managers as $manager)
                                    <x-about.team-card :person="$manager" :profile="$profileFor($manager)" />
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @endif

            <div class="about-team-groups">
            @foreach ($teamGroups as $group)
                <div class="about-team-group" style="--team-span: {{ max(2, min(8, $group['members']->count())) }}">
                    <div class="flex items-center gap-4">
                        <h3 class="type-role-label shrink-0 text-xs font-bold uppercase tracking-[0.18em] text-brand-navy">{{ $group['label'] }}</h3>
                        <span class="h-px flex-1 bg-slate-200"></span>
                        @if ($group['members']->count() > 2)
                            <span class="shrink-0 type-role-meta font-normal text-slate-500">{{ $group['members']->count() }} profil</span>
                        @endif
                    </div>
                    <div id="tim-{{ $group['key'] }}" class="about-team-grid mt-5 grid grid-cols-2 gap-x-4 gap-y-6 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-8">
                        @foreach ($group['members'] as $member)
                            <x-about.team-card :person="$member" :profile="$profileFor($member)" />
                        @endforeach
                    </div>
                    @if ($group['members']->count() > 4)
                        <button type="button" class="about-team-toggle" aria-controls="tim-{{ $group['key'] }}" aria-expanded="true" data-about-team-toggle hidden>Tampilkan {{ $group['members']->count() - 4 }} anggota lainnya</button>
                    @endif
                </div>
            @endforeach
            </div>
        </div>
    </section>

    <x-shared.cta-section
        heading-id="about-collaboration-heading"
        :eyebrow="$ctaEyebrow"
        :title="$ctaTitle"
        :body="$ctaBody"
        :primary-url="$ctaPrimaryUrl"
        :primary-label="$ctaPrimaryLabel"
        :secondary-url="$ctaSecondaryUrl"
        :secondary-label="$ctaSecondaryLabel"
    />
</div>
@endsection
