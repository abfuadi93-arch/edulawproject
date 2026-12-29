@extends('layouts.app')

@section('title', 'Tentang Kami dan Tim | Edulaw Project')
@section('meta_description', 'Kenali visi, perjalanan, dan tim Edulaw Project yang mengembangkan literasi, riset, publikasi, serta edukasi hukum untuk kepentingan publik.')

@push('styles')
<style>
    .about-team-toggle { display: none; }
    @media (max-width: 639px) {
        .about-team-toggle:not([hidden]) {
            display: block; width: 100%; min-height: 44px; margin-top: 20px; padding: 10px 16px;
            border: 1px solid #cbd5e1; border-radius: 10px; background: #fff;
            color: #253b66; font-size: var(--t-small); font-weight: var(--w-strong); text-align: center;
        }
        .about-team-toggle:focus-visible { outline: 2px solid #d9a441; outline-offset: 3px; }
        .about-team-grid[data-collapsed] > article:nth-child(n+5) { display: none; }
    }
    .about-team-groups { display: grid; gap: 40px 16px; margin-top: 40px; }
    .about-team-group { min-width: 0; }
    .about-team-rule { display: none; }
    @media (min-width: 1024px) {
        /* Kelompok selebar jumlah anggotanya, sehingga kelompok kecil berbagi baris. */
        .about-team-groups { grid-template-columns: repeat(8, minmax(0, 1fr)); }
        .about-team-group { grid-column: span var(--team-span); }
        .about-team-group .about-team-grid { grid-template-columns: repeat(var(--team-span), minmax(0, 1fr)); }
    }
    @media (min-width: 1280px) {
        .about-team-groups { grid-template-columns: repeat(var(--team-columns), minmax(0, 1fr)); gap: 0 16px; margin-bottom: -32px; }
        .about-team-group, .about-team-group .about-team-grid { display: contents; }
        .about-team-groups :is(.j-group, .about-team-rule) { display: flex; grid-column: var(--col) / span var(--span); grid-row: var(--row); margin-bottom: 20px; }
        .about-team-rule { overflow: hidden; align-items: end; padding-bottom: 8px; border-bottom: 1px solid #cfd8e3; color: #526175; font-size: var(--t-small); line-height: 24px; white-space: nowrap; }
        .about-team-grid > article { grid-column: var(--col); grid-row: var(--row); margin-bottom: 32px; }
        #main-content .journal .about-team-grid h4 { font-size: var(--t-small); }
        #main-content .about-team-grid p { letter-spacing: -.015em; word-spacing: 0; }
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
        ['name' => 'Abdul Basid Fuadi', 'call_name' => 'Fuadi', 'role' => 'Founder'],
        ['name' => 'Azmi Fathu Rohman', 'call_name' => 'Azmi', 'role' => 'Co-Founder'],
        ['name' => 'Faraz Almira Arelia', 'call_name' => 'Faraz', 'role' => 'Co-Founder'],
        ['name' => 'Umi Zakia Azzahro', 'call_name' => 'Zakia', 'role' => 'Co-Founder'],
    ];
    $leaders = collect($leaderDefinitions)->map(function (array $definition) use ($profileMap, $lookupKey, $profilePerson): array {
        $profile = $profileMap->get($lookupKey($definition['name']));
        if ($profile) {
            return array_merge($profilePerson($profile, $definition['role']), [
                'profile_role' => $definition['role'],
                'call_name' => $definition['call_name'],
                'organization_position' => $definition['role'],
            ]);
        }

        return [
            'name' => $definition['name'],
            'position' => $definition['role'],
            'job_title' => null,
            'profile_role' => $definition['role'],
            'call_name' => $definition['call_name'],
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

    // Layar lebar: kelompok berikutnya langsung mengisi sisa baris di kanan kelompok sebelumnya.
    // Pakai 8 atau 9 kolom, mana yang menyisakan ruang kosong lebih sedikit.
    $teamTotal = $teamGroups->sum(fn (array $group): int => $group['members']->count());
    $teamColumns = collect([8, 9])->sortBy(fn (int $columns): int => ($columns - $teamTotal % $columns) % $columns)->first();
    $teamStart = 0;
    $teamGroups = $teamGroups->map(function (array $group) use (&$teamStart, $teamColumns): array {
        $start = $teamStart;
        $teamStart += $group['members']->count();
        $segments = [];

        for ($position = $start; $position < $teamStart; $position += $span) {
            $column = $position % $teamColumns;
            $span = min($teamColumns - $column, $teamStart - $position);
            $segments[] = '--col: '.($column + 1).'; --span: '.$span.'; --row: '.(intdiv($position, $teamColumns) * 2 + 1);
        }

        return [...$group, 'start' => $start, 'segments' => $segments];
    });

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

<div class="journal about-page overflow-x-clip">
    <x-shared.primary-hero
        :title="$aboutHero?->title ?? 'Edulaw Project'"
        :description="$heroDescription"
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Tentang'],
        ]"
        :stats="$heroStats"
        panel-label="Dampak Edulaw Project"
    />

    <section class="j-section" aria-labelledby="why-edulaw-heading">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8 j-split">
            <div class="min-w-0">
                <x-shared.ruled-heading id="why-edulaw-heading">{{ $aboutWhy?->title ?? 'Mengapa Edulaw Hadir?' }}</x-shared.ruled-heading>
                @forelse ($whyParagraphs as $paragraph)
                    <p class="j-text j-intro">{{ $paragraph }}</p>
                @empty
                    <p class="j-text j-intro">Edulaw hadir karena persoalan hukum kerap rumit dan sulit dipahami masyarakat. Kesenjangan literasi hukum dapat memperlebar ketidakadilan dan melemahkan partisipasi warga. Melalui pendidikan, riset berbasis bukti, dan kolaborasi lintas sektor, kami berupaya mempersempit kesenjangan itu agar pengetahuan hukum dapat digunakan untuk kepentingan publik.</p>
                @endforelse
                <blockquote class="j-quote mt-6">“Pengetahuan hukum seharusnya menjadi milik semua, bukan hanya mereka yang berada di ruang kuasa.”</blockquote>
            </div>
            <div class="min-w-0">
                <x-shared.ruled-heading>Founder &amp; Co-Founder</x-shared.ruled-heading>
                <div class="j-people">
                    @foreach ($leaders as $leader)
                        <x-about.leadership-card :person="$leader" :profile="$profileFor($leader)" :role="$leader['profile_role']" />
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <section class="j-section j-tint" aria-label="Visi dan misi">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8 j-split j-split-third">
            <div class="min-w-0">
                <x-shared.ruled-heading>Visi</x-shared.ruled-heading>
                <p class="j-vision">{{ $vision }}</p>
            </div>
            <div class="min-w-0">
                <x-shared.ruled-heading>Misi</x-shared.ruled-heading>
                <ol class="j-numbered">
                    @foreach ($missions as $mission)
                        <li><span aria-hidden="true">{{ $loop->iteration }}</span><p>{{ $mission }}</p></li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    <section class="j-section" aria-labelledby="about-pillars-heading">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
            <x-shared.ruled-heading id="about-pillars-heading">Edukasi, Riset, Publikasi, dan Kolaborasi</x-shared.ruled-heading>
            <div class="j-points">
                @foreach ($focusAreas->take(4) as $item)
                    <article>
                        <h3>{{ $item['title'] }}</h3>
                        <p class="j-text">{{ $item['description'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="j-section" aria-labelledby="about-timeline-heading">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
            <x-shared.ruled-heading id="about-timeline-heading">{{ $aboutTimelineIntro?->title ?? 'Dari Forum Kecil Menuju Ekosistem Literasi Hukum' }}</x-shared.ruled-heading>
            <div class="j-points" style="--points: 3">
                @foreach ($timeline->take(6) as $item)
                    <article>
                        <p class="j-year">{{ $item['year'] }}</p>
                        <h3>{{ $item['title'] }}</h3>
                        <p class="j-text">{{ $item['description'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section id="tim" class="j-section scroll-mt-20" aria-labelledby="about-team-heading">
        <div class="mx-auto max-w-7xl px-5 sm:px-6 lg:px-8">
            <x-shared.ruled-heading id="about-team-heading">Penggerak Edulaw Project</x-shared.ruled-heading>

            @if ($directors->isNotEmpty() || $managers->isNotEmpty())
                <div @class(['about-leadership-grid grid gap-10 lg:gap-8', 'lg:grid-cols-3' => $directors->isNotEmpty() && $managers->isNotEmpty()])>
                    @if ($directors->isNotEmpty())
                        <div class="flex min-w-0 flex-col">
                            <h3 class="j-group">Director / Leadership</h3>
                            <div class="about-leadership-list mt-5 grid flex-1 gap-4">
                                @foreach ($directors as $director)
                                    <x-about.team-card :person="$director" :profile="$profileFor($director)" />
                                @endforeach
                            </div>
                        </div>
                    @endif
                    @if ($managers->isNotEmpty())
                        <div @class(['flex min-w-0 flex-col', 'lg:col-span-2' => $directors->isNotEmpty()])>
                            <h3 class="j-group">Manager</h3>
                            <div class="about-leadership-list mt-5 grid flex-1 gap-4 lg:grid-cols-2 lg:grid-rows-2 lg:grid-flow-col">
                                @foreach ($managers as $manager)
                                    <x-about.team-card :person="$manager" :profile="$profileFor($manager)" />
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @endif

            <div class="about-team-groups" style="--team-columns: {{ $teamColumns }}">
            @foreach ($teamGroups as $group)
                <div class="about-team-group" style="--team-span: {{ max(2, min(8, $group['members']->count())) }}">
                    <h3 class="j-group" style="{{ $group['segments'][0] }}">{{ $group['label'] }}@if ($group['members']->count() > 2)<small>{{ $group['members']->count() }} profil</small>@endif</h3>
                    @foreach (array_slice($group['segments'], 1) as $segment)
                        <div class="about-team-rule" style="{{ $segment }}" aria-hidden="true">{{ $group['label'] }} (lanjutan)</div>
                    @endforeach
                    <div id="tim-{{ $group['key'] }}" class="about-team-grid mt-5 grid grid-cols-2 gap-x-4 gap-y-6 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-8">
                        @foreach ($group['members'] as $member)
                            @php($place = $group['start'] + $loop->index)
                            <x-about.team-card :person="$member" :profile="$profileFor($member)" style="--col: {{ $place % $teamColumns + 1 }}; --row: {{ intdiv($place, $teamColumns) * 2 + 2 }}" />
                        @endforeach
                    </div>
                    @if ($group['members']->count() > 5)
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
