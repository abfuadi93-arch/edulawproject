<?php

use App\Models\Author;
use App\Models\Insight;
use App\Models\Multimedia;
use App\Models\Opportunity;
use App\Models\Program;
use App\Models\Publication;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

it('opens the homepage without leaking template expressions or invalid links', function () {
    $response = $this->get(route('home'));
    $response
        ->assertOk()
        ->assertDontSee('{{ insight.created_date }}', false)
        ->assertDontSee('{{ insight.author?.role_name }}', false)
        ->assertDontSee('{{ insight?.title }}', false)
        ->assertDontSee('{{ insight?.excerpt }}', false)
        ->assertDontSee('{{ publication.type }}', false)
        ->assertDontSee('{{ publication.title }}', false)
        ->assertDontSee('{{ publication.excerpt }}', false)
        ->assertDontSee('{{ publication.download_count }}', false)
        ->assertSee(route('insights.index'), false)
        ->assertSee(route('publications.index'), false)
        ->assertSee(route('programs.index'), false)
        ->assertSee(route('collaboration.index'), false)
        ->assertSee(route('privacy'), false)
        ->assertSee(route('terms'), false);

    preg_match_all('/\shref="([^"]*)"/i', $response->getContent(), $matches);

    expect($matches[1])
        ->not->toContain('', '#')
        ->each->not->toStartWith('javascript:');
});

it('serves the brand fonts locally without a third-party stylesheet chain', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('fonts.googleapis.com', false)
        ->assertDontSee('fonts.gstatic.com', false)
        ->assertDontSee('fonts.bunny.net', false)
        ->assertSee('font-family: "Lato"', false)
        ->assertSee('/build/assets/lato-400-normal-', false)
        ->assertSee('/build/assets/lato-700-normal-', false)
        ->assertDontSee('/build/assets/lato-900-normal-', false);
});

it('does not load AdSense on the home page', function () {
    $response = $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-7017591389930348', false)
        ->assertDontSee('fundingchoicesmessages.google.com', false);

    $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true, flags: JSON_THROW_ON_ERROR);
    $scriptPath = public_path('build/'.$manifest['resources/js/app.js']['file']);

    $document = new DOMDocument;
    $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
    $scripts = (new DOMXPath($document))->query('//head/script[contains(@src, "pagead2.googlesyndication.com/pagead/js/adsbygoogle.js")]');
    expect($scripts->length)->toBe(0)
        ->and(file_get_contents($scriptPath))->not->toContain('adsbygoogle.js')
        ->and(filesize($scriptPath))->toBeLessThan(10 * 1024)
        ->and($response->getContent())->toContain(basename($scriptPath));
});

it('places Tentang after Multimedia in the primary navigation', function () {
    $response = $this->get(route('home'));
    $document = new DOMDocument;
    $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);
    $items = collect($xpath->query('//nav[@aria-label="Navigasi utama"]/a'))
        ->map(fn (DOMNode $node): string => trim($node->textContent))
        ->values()
        ->all();

    expect($items)->toBe([
        'Program',
        'Editorial',
        'Riset & Publikasi',
        'Peluang',
        'Multimedia',
        'Tentang',
    ]);
});

it('shows compact empty states and omits unavailable publication statistics', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Editorial terbaru sedang disiapkan.')
        ->assertSee('Lihat Semua Editorial')
        ->assertSee('Publikasi sedang disiapkan.')
        ->assertSee('Program terbaru sedang disiapkan.')
        ->assertSee('Belum ada peluang yang sedang dibuka.')
        ->assertDontSee('Peluang aktif dengan tenggat terdekat')
        ->assertDontSee('Belajar Hukum Melalui Beragam Format')
        ->assertDontSee('Total Unduhan')
        ->assertDontSee('Dokumen Tersedia')
        ->assertDontSee('Terpopuler (30 hari)')
        ->assertDontSee('Unduh atau buka publikasi');
});

it('renders available homepage data safely without inventing missing metadata', function () {
    $insight = Insight::query()->create([
        'title' => 'Analisis Hukum <script>alert("x")</script>',
        'slug' => 'analisis-hukum-aman',
        'excerpt' => 'Ringkasan analisis yang tersedia.',
        'content' => 'Isi analisis.',
        'status' => 'published',
        'published_at' => now()->subDay(),
        'reading_time' => 7,
        'featured' => true,
    ]);

    $publication = Publication::query()->create([
        'title' => 'Kajian Kebijakan Digital',
        'slug' => 'kajian-kebijakan-digital',
        'excerpt' => 'Ringkasan kajian.',
        'status' => 'published',
        'published_at' => now()->toDateString(),
        'featured' => true,
    ]);

    $program = Program::query()->create([
        'name' => 'Kelas Hukum Publik',
        'slug' => 'kelas-hukum-publik',
        'short_description' => 'Kelas untuk memahami hukum publik.',
        'event_date' => now()->addWeek(),
        'status' => 'upcoming',
        'publication_status' => 'published',
        'featured' => true,
    ]);

    $response = $this->get(route('home'));
    $document = new DOMDocument;
    $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);

    $response
        ->assertOk()
        ->assertSee($insight->title)
        ->assertSee(route('insights.show', $insight->slug), false)
        ->assertSee($publication->title)
        ->assertSee(route('publications.show', $publication->slug), false)
        ->assertSee($program->name)
        ->assertSee(route('programs.show', $program->slug), false)
        ->assertDontSee($insight->excerpt)
        ->assertDontSee($publication->excerpt)
        ->assertDontSee($program->short_description)
        ->assertDontSee('<script>alert("x")</script>', false)
        ->assertDontSee('Unduh atau buka publikasi')
        ->assertDontSee('PDF')
        ->assertDontSee('12 hlm');

    expect($xpath->query('//article[@data-home-publication]//a//a')->length)->toBe(0);
});

it('prioritizes ongoing programs and limits the homepage program section to three active records', function () {
    $ongoing = Program::query()->create([
        'name' => 'Program Sedang Berjalan',
        'slug' => 'program-sedang-berjalan',
        'event_date' => now()->subDay(),
        'end_date' => now()->addDay(),
        'status' => 'ongoing',
        'publication_status' => 'published',
    ]);

    $upcomingPrograms = collect(range(1, 4))->map(fn (int $position) => Program::query()->create([
        'name' => "Program Mendatang {$position}",
        'slug' => "program-mendatang-{$position}",
        'event_date' => now()->addDays($position),
        'status' => 'upcoming',
        'publication_status' => 'published',
    ]));

    $archived = Program::query()->create([
        'name' => 'Program Arsip Beranda',
        'slug' => 'program-arsip-beranda',
        'event_date' => now()->subMonth(),
        'status' => 'archived',
        'publication_status' => 'published',
    ]);

    $response = $this->get(route('home'));
    $html = $response->getContent();
    $response
        ->assertOk()
        ->assertSeeInOrder([
            $ongoing->name,
            $upcomingPrograms[0]->name,
            $upcomingPrograms[1]->name,
        ])
        ->assertDontSee($upcomingPrograms[2]->name)
        ->assertDontSee($upcomingPrograms[3]->name)
        ->assertDontSee($archived->name)
        ->assertSee(route('programs.index'), false)
        ->assertSee(route('programs.show', $ongoing->slug), false);

    expect(substr_count($html, 'data-home-program'))->toBe(3);
});

it('falls back to the nearest archived programs when no active program exists', function () {
    $archivedPrograms = collect(range(1, 4))->map(fn (int $position) => Program::query()->create([
        'name' => "Program Arsip Terdekat {$position}",
        'slug' => "program-arsip-terdekat-{$position}",
        'event_date' => now()->subDays($position),
        'publication_status' => 'published',
    ]));

    $draftArchive = Program::query()->create([
        'name' => 'Program Arsip Draft',
        'slug' => 'program-arsip-draft',
        'event_date' => now()->subDays(1),
        'publication_status' => 'draft',
    ]);

    $response = $this->get(route('home'));
    $html = $response->getContent();

    $response
        ->assertOk()
        ->assertSeeInOrder([
            $archivedPrograms[0]->name,
            $archivedPrograms[1]->name,
            $archivedPrograms[2]->name,
        ])
        ->assertDontSee($archivedPrograms[3]->name)
        ->assertDontSee($draftArchive->name)
        ->assertDontSee('Program terbaru sedang disiapkan.')
        ->assertSee('Arsip');

    expect(substr_count($html, 'data-home-program'))->toBe(3);
});

it('combines one editor pick with five latest editorial items without duplicates', function () {
    $featured = Insight::query()->create([
        'title' => 'Insight Utama Beranda',
        'slug' => 'insight-utama-beranda',
        'status' => 'published',
        'published_at' => now()->subMonth(),
        'featured' => true,
    ]);

    $latest = collect(range(1, 7))->map(fn (int $position) => Insight::query()->create([
        'title' => "Insight Published {$position}",
        'slug' => "insight-published-{$position}",
        'excerpt' => "Ringkasan Insight Published {$position}",
        'status' => 'published',
        'published_at' => now()->subDays($position),
    ]));

    $draft = Insight::query()->create([
        'title' => 'Insight Draft Beranda',
        'slug' => 'insight-draft-beranda',
        'status' => 'draft',
        'published_at' => now(),
    ]);

    $reviewed = Insight::query()->create([
        'title' => 'Insight Reviewed Beranda',
        'slug' => 'insight-reviewed-beranda',
        'status' => 'reviewed',
        'published_at' => now(),
    ]);

    $response = $this->get(route('home'));
    $html = $response->getContent();
    $editorialSection = Str::betweenFirst($html, '<section id="editorial-pilihan"', '</section>');
    $latestEditorials = Str::betweenFirst($html, '<section id="artikel-terbaru"', '</section>');

    $response
        ->assertOk()
        ->assertSee($featured->title)
        ->assertDontSee($draft->title)
        ->assertDontSee($reviewed->title)
        ->assertSee(route('insights.index'), false);

    expect(substr_count($latestEditorials, '<article data-home-insight '))->toBe(5)
        ->and(substr_count($editorialSection, 'data-home-insight-featured'))->toBe(1)
        ->and(substr_count($html, 'id="editorial-pilihan"'))->toBe(1)
        ->and($html)->not->toContain('id="edulaw-insight"')
        ->and($editorialSection)->toContain($featured->title)
        ->and($latestEditorials)->not->toContain($featured->title)
        ->and($latestEditorials)->not->toContain($latest[0]->excerpt)
        ->and(Str::betweenFirst($html, 'data-home-lead', '</article>'))->toContain($latest[0]->title)
        ->and($latestEditorials)->not->toContain($latest[0]->title)
        ->and($latestEditorials)->toContain($latest[5]->title)
        ->and($latestEditorials)->not->toContain($latest[6]->title)
        ->and(strpos($latestEditorials, $latest[1]->title))->toBeLessThan(strpos($latestEditorials, $latest[2]->title));
});

it('keeps the latest editorial items distinct when the editor pick uses the newest fallback', function () {
    $insights = collect(range(1, 7))->map(fn (int $position) => Insight::query()->create([
        'title' => "Insight Fallback {$position}",
        'slug' => "insight-fallback-{$position}",
        'status' => 'published',
        'published_at' => now()->subDays($position),
    ]));

    $html = $this->get(route('home'))->assertOk()->getContent();
    $editorialSection = Str::betweenFirst($html, '<section id="editorial-pilihan"', '</section>');
    $latestEditorials = Str::betweenFirst($html, '<section id="artikel-terbaru"', '</section>');

    expect(substr_count($latestEditorials, '<article data-home-insight '))->toBe(5)
        ->and(substr_count($editorialSection, 'data-home-insight-featured'))->toBe(1)
        ->and($latestEditorials)->not->toContain($insights[0]->title)
        ->and(Str::betweenFirst($html, 'data-home-lead', '</article>'))->toContain($insights[0]->title)
        ->and($editorialSection)->toContain($insights[1]->title)
        ->and($latestEditorials)->not->toContain($insights[1]->title)
        ->and($latestEditorials)->toContain($insights[2]->title)
        ->and($latestEditorials)->toContain($insights[6]->title);
});

it('limits publications to two published records and excludes non-published records', function () {
    $published = collect(range(1, 5))->map(fn (int $position) => Publication::query()->create([
        'title' => "Publikasi Published {$position}",
        'slug' => "publikasi-published-{$position}",
        'status' => 'published',
        'published_at' => now()->subDays($position)->toDateString(),
    ]));

    $draft = Publication::query()->create([
        'title' => 'Publikasi Draft Beranda',
        'slug' => 'publikasi-draft-beranda',
        'status' => 'draft',
    ]);

    $reviewed = Publication::query()->create([
        'title' => 'Publikasi Reviewed Beranda',
        'slug' => 'publikasi-reviewed-beranda',
        'status' => 'reviewed',
    ]);

    $response = $this->get(route('home'));
    $html = $response->getContent();
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);

    $response
        ->assertOk()
        ->assertSee($published[0]->title)
        ->assertSee($published[1]->title)
        ->assertDontSee($published[2]->title)
        ->assertDontSee($published[3]->title)
        ->assertDontSee($published[4]->title)
        ->assertDontSee($draft->title)
        ->assertDontSee($reviewed->title)
        ->assertSee(route('publications.index'), false)
        ->assertSee(route('publications.show', $published[0]->slug), false);

    expect($xpath->query('//article[@data-home-publication]')->length)->toBe(2)
        ->and($xpath->query('//article[@data-home-publication]//h3')->length)->toBe(2)
        ->and($xpath->query('//article[@data-home-publication]/a')->length)->toBe(2)
        ->and($xpath->query('//article[@data-home-publication]//a//a')->length)->toBe(0);
});

it('renders the about section followed by the active collaboration call to action', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSeeInOrder([
            'id="artikel-terbaru"',
            'id="opportunities"',
            'id="topik-editorial"',
            'id="editorial-pilihan"',
            'id="program-edulaw"',
            'id="riset-publikasi"',
            'id="tentang-edulaw"',
            'Bangun ruang literasi hukum bersama Edulaw Project.',
        ], false)
        ->assertSee('Tentang Edulaw')
        ->assertSee('Ruang belajar dan riset hukum untuk kepentingan publik.')
        ->assertSee(route('about'), false)
        ->assertSee('Ajukan Kolaborasi')
        ->assertSee(route('collaboration.index'), false)
        ->assertDontSee('Open Submission')
        ->assertDontSee('Kanal pengiriman tulisan belum dibuka.');
});

it('uses the two canonical hero calls to action', function () {
    Multimedia::query()->create([
        'title' => 'Video untuk Anchor Multimedia',
        'type' => 'video',
        'platform' => 'youtube',
        'media_url' => 'https://youtube.com/watch?v=anchor12345',
        'status' => 'published',
    ]);

    $response = $this->get(route('home'));
    $html = $response->getContent();
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);

    $response
        ->assertOk()
        ->assertSee('Jelajahi Editorial')
        ->assertSee('Lihat Riset &amp; Publikasi', false)
        ->assertSee('id="program-edulaw"', false)
        ->assertSee('id="editorial-pilihan"', false)
        ->assertDontSee('id="edulaw-insight"', false)
        ->assertSee('id="riset-publikasi"', false)
        ->assertSee('id="multimedia"', false);

    expect($xpath->query('//*[@data-home-hero]//a')->length)->toBe(2)
        ->and($xpath->query('//*[@data-home-hero]//a[@href="'.route('insights.index').'"]')->length)->toBe(1)
        ->and($xpath->query('//*[@data-home-hero]//a[@href="'.route('publications.index').'"]')->length)->toBe(1)
        ->and($xpath->query('//*[@data-home-hero]//a[@href="'.route('collaboration.index').'"]')->length)->toBe(0);
});

it('shows all dynamic credibility statistics using only public record statuses', function () {
    $publishedInsight = Insight::query()->create([
        'title' => 'Insight Kredibilitas',
        'slug' => 'insight-kredibilitas',
        'status' => 'published',
        'published_at' => now()->subDay(),
    ]);
    Insight::query()->create([
        'title' => 'Insight Draf Statistik',
        'slug' => 'insight-draf-statistik',
        'status' => 'draft',
    ]);

    Publication::query()->create([
        'title' => 'Publikasi Kredibilitas',
        'slug' => 'publikasi-kredibilitas',
        'status' => 'published',
        'published_at' => now()->toDateString(),
    ]);
    Publication::query()->create([
        'title' => 'Publikasi Reviewed Statistik',
        'slug' => 'publikasi-reviewed-statistik',
        'status' => 'reviewed',
    ]);

    Multimedia::query()->create([
        'title' => 'Video Statistik Publik',
        'slug' => 'video-statistik-publik',
        'type' => 'video',
        'platform' => 'youtube',
        'status' => 'published',
        'published_at' => now()->subDay(),
    ]);
    Multimedia::query()->create([
        'title' => 'Video Statistik Draf',
        'slug' => 'video-statistik-draf',
        'type' => 'video',
        'platform' => 'youtube',
        'status' => 'draft',
    ]);

    Program::query()->create([
        'name' => 'Program Terlaksana Statistik',
        'slug' => 'program-terlaksana-statistik',
        'status' => 'archived',
        'publication_status' => 'published',
    ]);
    Program::query()->create([
        'name' => 'Program Arsip Draf Statistik',
        'slug' => 'program-arsip-draf-statistik',
        'status' => 'archived',
        'publication_status' => 'draft',
    ]);

    $activeAuthor = Author::query()->create([
        'name' => 'Kontributor Aktif Statistik',
        'slug' => 'kontributor-aktif-statistik',
        'is_active' => true,
        'show_in_contributor_section' => true,
    ]);
    $activeAuthor->insights()->attach($publishedInsight->id, ['author_order' => 1, 'role' => 'Penulis']);
    Author::query()->create([
        'name' => 'Kontributor Nonaktif Statistik',
        'slug' => 'kontributor-nonaktif-statistik',
        'is_active' => false,
    ]);

    Opportunity::query()->create([
        'title' => 'Peluang Statistik Aktif',
        'slug' => 'peluang-statistik-aktif',
        'status' => 'open',
        'deadline' => today()->addWeek(),
        'application_link' => 'https://example.test/opportunity-statistik',
    ]);
    Opportunity::query()->create([
        'title' => 'Peluang Statistik Kedaluwarsa',
        'slug' => 'peluang-statistik-kedaluwarsa',
        'status' => 'open',
        'deadline' => today()->subDay(),
    ]);

    $response = $this->get(route('home'))->assertOk();
    $html = $response->getContent();
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);

    expect($html)->not->toContain('data-home-stat=')
        ->and(substr_count($html, 'data-home-impact-stat='))->toBe(5)
        ->and($html)->not->toContain('data-home-impact-stat="Riset &amp; Publikasi"')
        ->and($html)->not->toContain('data-home-impact-stat="Peserta"');

    foreach (['Tulisan Terbit', 'Program Edulaw', 'Konten Multimedia', 'Kontributor Aktif', 'Peluang Aktif'] as $label) {
        $response->assertSee('data-home-impact-stat="'.e($label).'"', false);
        expect(trim($xpath->query('//*[@data-home-impact-stat="'.$label.'"]//dd')->item(0)?->textContent ?? ''))->toBe('1');
    }
});

it('keeps every dynamic credibility statistic visible when its value is zero', function () {
    Insight::query()->create([
        'title' => 'Satu-satunya Statistik',
        'slug' => 'satu-satunya-statistik',
        'status' => 'published',
        'published_at' => now()->subDay(),
    ]);

    $response = $this->get(route('home'))->assertOk();

    expect(substr_count($response->getContent(), 'data-home-impact-stat='))->toBe(5);
    $response
        ->assertSee('data-home-impact-stat="Tulisan Terbit"', false)
        ->assertSee('data-home-impact-stat="Program Edulaw"', false);
});

it('keeps contributor profile cards off the homepage', function () {
    $author = Author::query()->create([
        'name' => 'Siti Zahra',
        'slug' => 'siti-zahra-homepage',
        'position' => 'Managing Program',
        'institution' => 'Edulaw Project',
        'interests' => ['Constitutional Law', 'Human Rights'],
        'is_active' => true,
        'show_in_contributor_section' => true,
    ]);
    $insight = Insight::query()->create([
        'title' => 'Tulisan Siti Zahra',
        'slug' => 'tulisan-siti-zahra',
        'status' => 'published',
        'published_at' => now()->subDay(),
    ]);
    $author->insights()->attach($insight->id, ['author_order' => 1, 'role' => 'Penulis']);

    $response = $this->get(route('home'))->assertOk();

    $response
        ->assertDontSee('id="kontributor"', false)
        ->assertDontSee('data-home-author', false)
        ->assertDontSee(route('profiles.show', $author->slug), false);
});

it('keeps editorial theme cards concise without their descriptions', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('Tata kelola, kelembagaan, dan kebijakan publik.')
        ->assertDontSee('Memahami konsep, asas, dan istilah hukum.')
        ->assertDontSee('Perkembangan regulasi dan kebijakan terbaru.')
        ->assertDontSee('Analisis isu hukum dan kebijakan kontemporer.');
});

it('keeps identity, SEO, footer legal links, and dynamic copyright robust', function () {
    $response = $this->get(route('home'));
    $html = $response->getContent();

    $response
        ->assertOk()
        ->assertSee('Edulaw Project')
        ->assertSee('rel="canonical" href="'.route('home').'"', false)
        ->assertSee('property="og:url" content="'.route('home').'"', false)
        ->assertSee('application/ld+json', false)
        ->assertSee(route('privacy'), false)
        ->assertSee(route('terms'), false)
        ->assertSee('© '.now()->year.' Edulaw Project', false)
        ->assertDontSee('Disclaimer')
        ->assertDontSee('PT Edu Kreasi Nusantara');

    preg_match_all('/\shref="([^"]*)"/i', $html, $matches);

    expect($matches[1])->not->toContain('', '#');
});

it('only exposes the available public legal pages from the footer', function () {
    $this->get(route('privacy'))
        ->assertOk()
        ->assertSee('Kebijakan Privasi');

    $this->get(route('terms'))
        ->assertOk()
        ->assertSee('Syarat &amp; Ketentuan', false);

    expect(Route::has('disclaimer'))->toBeFalse()
        ->and(Route::has('writer-guidelines'))->toBeFalse();
});

it('does not fail when optional site identity and contact settings are null', function () {
    config([
        'edulaw.site.short_description' => null,
        'edulaw.site.tagline' => null,
        'edulaw.site.footer_logo' => null,
        'edulaw.contact.email' => null,
        'edulaw.contact.whatsapp_label' => null,
        'edulaw.contact.whatsapp_url' => null,
        'edulaw.contact.location' => null,
        'edulaw.social.instagram_url' => null,
        'edulaw.social.linkedin_url' => null,
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Edulaw Project')
        ->assertDontSee('mailto:', false)
        ->assertDontSee('wa.me', false);
});

it('shows the dynamic impact statistics just above the about section', function () {
    $response = $this->get(route('home'));
    $html = $response->getContent();

    $response->assertOk();

    expect(substr_count($html, 'data-home-pillar'))->toBe(0)
        ->and(substr_count($html, 'data-home-impact-stat='))->toBe(5)
        ->and(strpos($html, 'data-home-hero'))->toBeLessThan(strpos($html, 'data-home-impact-stat='))
        ->and(strpos($html, 'id="editorial-pilihan"'))->toBeLessThan(strpos($html, 'data-home-impact-stat='))
        ->and(strpos($html, 'data-home-impact-stat='))->toBeLessThan(strpos($html, 'id="tentang-edulaw"'));
});

it('shows at most four active opportunities ordered by nearest deadline in a one plus three hierarchy', function () {
    $types = ['competition', 'fellowship', 'scholarship', 'call_for_paper', 'internship', 'open_collaboration'];
    $opportunities = collect(range(1, 6))->map(fn (int $position) => Opportunity::query()->create([
        'title' => "Peluang Aktif {$position}",
        'slug' => "peluang-aktif-{$position}",
        'type' => $types[($position - 1) % count($types)],
        'excerpt' => "Ringkasan peluang {$position}.",
        'poster' => "opportunities/poster-{$position}.webp",
        'deadline' => now()->addDays($position)->toDateString(),
        'application_link' => "https://example.test/apply/{$position}",
        'location' => $position === 1 ? 'Jakarta' : 'Indonesia',
        'format' => $position === 1 ? 'hybrid' : 'online',
        'status' => 'open',
        'featured' => $position === 6,
    ]));

    $expired = Opportunity::query()->create([
        'title' => 'Peluang Kedaluwarsa',
        'slug' => 'peluang-kedaluwarsa',
        'deadline' => now()->subDay()->toDateString(),
        'application_link' => 'https://example.test/expired',
        'status' => 'open',
    ]);

    $closed = Opportunity::query()->create([
        'title' => 'Peluang Ditutup',
        'slug' => 'peluang-ditutup',
        'deadline' => now()->addDay()->toDateString(),
        'application_link' => 'https://example.test/closed',
        'status' => 'closed',
    ]);

    $invalid = Opportunity::query()->create([
        'title' => 'Peluang Tanpa Tautan Eksternal',
        'slug' => 'peluang-tanpa-tautan-eksternal',
        'deadline' => now()->addDay()->toDateString(),
        'application_link' => '/peluang/internal',
        'status' => 'open',
    ]);

    $response = $this->get(route('home'));
    $html = $response->getContent();
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);

    $response
        ->assertOk()
        ->assertSeeInOrder([
            $opportunities[0]->title,
            $opportunities[1]->title,
            $opportunities[2]->title,
            $opportunities[3]->title,
        ])
        ->assertDontSee($opportunities[4]->title)
        ->assertDontSee($opportunities[5]->title)
        ->assertDontSee($expired->title)
        ->assertDontSee($closed->title)
        ->assertDontSee($invalid->title)
        ->assertDontSee('href="https://example.test/apply/1"', false)
        ->assertSee('href="'.route('opportunities.show', $opportunities[0]->slug).'"', false)
        ->assertSee('alt="Poster Peluang Aktif 1"', false)
        ->assertSee('Jakarta')
        ->assertSee('Hybrid')
        ->assertSee('Lihat Detail →')
        ->assertDontSee('Lihat Peluang')
        ->assertSee('Ragam kesempatan untuk belajar, berkembang, dan memberi dampak nyata.');

    foreach ($opportunities->take(4) as $opportunity) {
        $response->assertDontSee($opportunity->excerpt)
            ->assertSee('href="'.route('opportunities.show', $opportunity->slug).'"', false);
    }

    expect($xpath->query('//*[@data-home-opportunity]')->length)->toBe(4)
        ->and($xpath->query('//*[@data-home-opportunity-featured]')->length)->toBe(1)
        ->and($xpath->query('//*[@data-home-opportunity-secondary]')->length)->toBe(3)
        ->and($xpath->query('//*[@data-home-opportunity-bottom]')->length)->toBe(0)
        ->and($xpath->query('//*[@data-home-opportunity]//img')->length)->toBe(4)
        ->and($xpath->query('//*[@data-home-opportunity]//*[@data-home-opportunity-fallback]')->length)->toBe(4)
        ->and($xpath->query('//*[@data-home-opportunity]//a[contains(@href, "example.test/apply/")]')->length)->toBe(0)
        ->and($xpath->query('//*[@data-home-opportunity]//a[@target="_blank" and @rel="noopener noreferrer"]')->length)->toBe(0)
        ->and($xpath->query('//*[@data-home-opportunity-secondary]//*[contains(text(), "Batas akhir")]')->length)->toBe(3);
});

it('excludes expired open opportunities and renders the opportunities empty state', function () {
    $expired = Opportunity::query()->create([
        'title' => 'Peluang Open Lewat Tenggat',
        'slug' => 'peluang-open-lewat-tenggat',
        'type' => 'fellowship',
        'deadline' => now()->subDay()->toDateString(),
        'application_link' => 'https://example.test/expired-open',
        'status' => 'open',
    ]);

    $response = $this->get(route('home'));

    $response
        ->assertOk()
        ->assertDontSee($expired->title)
        ->assertSee('Belum ada peluang yang sedang dibuka.')
        ->assertDontSee('data-home-opportunity', false);
});

it('shows one featured and at most three secondary multimedia teasers', function () {
    $items = collect(range(1, 4))->map(fn (int $position) => Multimedia::query()->create([
        'title' => "Multimedia Terbaru {$position}",
        'slug' => "multimedia-terbaru-{$position}",
        'type' => 'video',
        'description' => "Deskripsi multimedia {$position}.",
        'media_url' => "https://video.example.test/watch/{$position}",
        'platform' => 'youtube',
        'published_at' => now()->subDays($position),
        'status' => 'published',
    ]));

    $draft = Multimedia::query()->create([
        'title' => 'Multimedia Draft',
        'slug' => 'multimedia-draft',
        'type' => 'video',
        'media_url' => 'https://video.example.test/draft',
        'published_at' => now(),
        'status' => 'draft',
    ]);

    $withoutLink = Multimedia::query()->create([
        'title' => 'Multimedia Tanpa Tautan',
        'slug' => 'multimedia-tanpa-tautan',
        'type' => 'video',
        'media_url' => '',
        'platform' => 'youtube',
        'published_at' => now(),
        'status' => 'published',
    ]);

    $response = $this->get(route('home'));
    $html = $response->getContent();
    $featuredEditorialStart = strpos($html, '<section id="editorial-pilihan"');
    $topicsStart = strpos($html, '<section id="topik-editorial"');
    $programStart = strpos($html, '<section id="program-edulaw"');
    $publicationStart = strpos($html, '<section id="riset-publikasi"');
    $opportunityStart = strpos($html, '<section id="opportunities"');
    $aboutStart = strpos($html, '<section id="tentang-edulaw"');
    $multimediaStart = strpos($html, '<section id="multimedia"');
    $nextSectionStart = strpos($html, '<section', $multimediaStart + 1);

    $response
        ->assertOk()
        ->assertSeeInOrder($items->pluck('title')->all())
        ->assertDontSee($draft->title)
        ->assertDontSee($withoutLink->title)
        ->assertSee(route('multimedia.index'), false)
        ->assertSee('Belajar Hukum Melalui Beragam Format')
        ->assertSee('Lihat Semua Multimedia')
        ->assertSeeInOrder([
            'Belajar Hukum Melalui Beragam Format',
            'Tentang Edulaw',
            'Bangun ruang literasi hukum bersama Edulaw Project.',
        ])
        ->assertDontSee('<iframe', false)
        ->assertDontSee('autoplay', false);

    foreach ($items as $item) {
        $response->assertDontSee($item->description);
    }

    $multimediaSection = substr(
        $html,
        $multimediaStart,
        $nextSectionStart - $multimediaStart,
    );

    expect($featuredEditorialStart)->toBeLessThan($topicsStart)
        ->and($topicsStart)->toBeLessThan($publicationStart)
        ->and($publicationStart)->toBeLessThan($programStart)
        ->and($programStart)->toBeLessThan($opportunityStart)
        ->and($opportunityStart)->toBeLessThan($multimediaStart)
        ->and($multimediaStart)->toBeLessThan($aboutStart)
        ->and(substr_count($html, 'data-home-multimedia '))->toBe(4)
        ->and(substr_count($html, 'data-home-multimedia-featured'))->toBe(1)
        ->and(substr_count($html, 'data-home-multimedia-secondary'))->toBe(3)
        ->and($multimediaSection)->toContain('from-slate-950/95')
        ->and($multimediaSection)->toContain('Tonton Video')
        ->and($multimediaSection)->toContain('aspect-video w-28')
        ->and($multimediaSection)->not->toContain('home-empty-state');
});

it('hides the homepage multimedia section when there is no published youtube video', function () {
    Multimedia::query()->create([
        'title' => 'Multimedia Draft Saja',
        'type' => 'video',
        'platform' => 'youtube',
        'media_url' => 'https://youtube.com/watch?v=draftonly1',
        'status' => 'draft',
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('Belajar Hukum Melalui Beragam Format')
        ->assertDontSee('data-home-multimedia', false);
});

it('provides semantic landmarks, a single page heading, and accessible mobile navigation controls', function () {
    $response = $this->get(route('home'));
    $html = $response->getContent();
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);

    $response
        ->assertOk()
        ->assertSee('href="#main-content"', false)
        ->assertSee('id="main-content"', false)
        ->assertSee('aria-label="Navigasi utama"', false)
        ->assertSee('aria-label="Navigasi mobile"', false)
        ->assertSee('aria-controls="mobile-navigation"', false)
        ->assertSee('id="mobile-navigation"', false)
        ->assertSee('data-mobile-menu-button', false)
        ->assertSee('aria-expanded="false"', false)
        ->assertSee('data-mobile-navigation', false)
        ->assertSee('Menu utama')
        ->assertSee('role="dialog"', false)
        ->assertSee('aria-modal="true"', false)
        ->assertSee('Cari artikel, program, atau publikasi')
        ->assertSee('h-[calc(100dvh-4rem)]', false)
        ->assertSee('xl:hidden', false)
        ->assertSee('xl:flex', false)
        ->assertSee('focus-visible:outline', false)
        ->assertSee('fetchpriority="high"', false)
        ->assertSee('loading="eager"', false)
        ->assertSee('decoding="async"', false);

    expect(substr_count($html, '<h1'))->toBe(1)
        ->and(substr_count($html, '<main'))->toBe(1)
        ->and(substr_count($html, '<header'))->toBe(1)
        ->and(substr_count($html, '<footer'))->toBe(1)
        ->and($xpath->query('//img[not(@alt) or normalize-space(@alt) = ""]')->length)->toBe(0)
        ->and($xpath->query('//a//a')->length)->toBe(0);
});

it('names the opportunities channel Peluang and the editorial channel Editorial on public pages', function (string $path) {
    $text = strip_tags(preg_replace('/<(script|style)\b.*?<\/\1>/is', '', $this->get($path)->assertOk()->getContent()));

    expect($text)->not->toMatch('/\bOpportunit(y|ies)\b/i')
        ->and($text)->not->toMatch('/(?<!Edulaw )\bInsight\b/');
})->with(['/', '/insight', '/riset-publikasi', '/program', '/opportunities', '/multimedia', '/search', '/syarat-ketentuan', '/kebijakan-privasi']);

it('places opportunities directly after the latest articles', function () {
    $html = $this->get(route('home'))->assertOk()->getContent();

    expect($html)->toContain('Belum ada peluang yang sedang dibuka.')
        ->toMatch('/id="artikel-terbaru".*?<\/section>\s*<section id="opportunities"/s');
});

it('orders homepage opportunities by nearest deadline and leaves out expired ones', function () {
    foreach (['Tanpa Tenggat' => null, 'Tenggat Jauh' => 20, 'Sudah Lewat' => -2, 'Tenggat Dekat' => 3] as $title => $days) {
        Opportunity::query()->create([
            'title' => $title, 'slug' => str($title)->slug(), 'status' => 'open',
            'application_link' => 'https://example.test/daftar', 'deadline' => $days === null ? null : now()->addDays($days),
        ]);
    }

    $this->get(route('home'))->assertViewHas('latestOpportunities',
        fn ($items): bool => $items->pluck('title')->all() === ['Tenggat Dekat', 'Tenggat Jauh', 'Tanpa Tenggat']);
});
