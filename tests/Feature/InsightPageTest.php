<?php

use App\Models\Author;
use App\Models\Insight;
use App\Models\InsightCategory;
use App\Models\LegalField;
use App\Models\PageVisit;
use App\Models\Tag;

test('article topics link to an exact tag filter and exclude unpublished articles', function () {
    $tag = Tag::query()->create(['name' => 'Mahkamah Konstitusi', 'slug' => 'mahkamah-konstitusi']);
    $category = InsightCategory::query()->create(['name' => 'Legal 101', 'slug' => 'legal-101', 'is_active' => true]);
    $matching = Insight::query()->create([
        'title' => 'Kewenangan Pengujian Undang-Undang',
        'slug' => 'kewenangan-pengujian',
        'insight_category_id' => $category->id,
        'content' => '<p>Pembahasan kewenangan pengujian.</p>',
        'status' => 'published',
        'published_at' => now()->subDay(),
    ]);
    $matching->tags()->attach($tag);

    foreach (['draft', 'scheduled', 'untagged'] as $variant) {
        $article = Insight::query()->create([
            'title' => 'Mahkamah Konstitusi '.$variant,
            'slug' => 'mahkamah-konstitusi-'.$variant,
            'insight_category_id' => $category->id,
            'content' => '<p>Mahkamah Konstitusi.</p>',
            'status' => $variant === 'draft' ? 'draft' : 'published',
            'published_at' => $variant === 'scheduled' ? now()->addDay() : now()->subDay(),
        ]);
        if ($variant !== 'untagged') {
            $article->tags()->attach($tag);
        }
    }

    $this->get(route('insights.show', $matching->slug))
        ->assertOk()
        ->assertSee('href="'.route('insights.index', ['tag' => $tag->slug]).'#insight-archive"', false)
        ->assertSee('rel="tag"', false);

    foreach ([['tag' => $tag->slug], ['tag' => $tag->slug, 'category' => $category->slug, 'sort' => 'oldest']] as $filters) {
        $this->get(route('insights.index', $filters))
            ->assertOk()
            ->assertViewHas('insights', fn ($insights) => $insights->pluck('id')->all() === [$matching->id])
            ->assertSee('1 tulisan · Mahkamah Konstitusi')
            ->assertSee('name="tag" value="mahkamah-konstitusi"', false)
            ->assertSee('Atur ulang');
    }

    $this->get(route('insights.index', ['tag' => 'unknown-tag']))
        ->assertOk()
        ->assertViewHas('insights', fn ($insights) => $insights->isEmpty());
});

test('tag archive preserves its filter when paginating', function () {
    $tag = Tag::query()->create(['name' => 'Konstitusi', 'slug' => 'konstitusi']);
    foreach (range(1, 13) as $number) {
        $article = Insight::query()->create([
            'title' => 'Artikel bertopik '.$number,
            'slug' => 'artikel-bertopik-'.$number,
            'content' => '<p>Isi artikel.</p>',
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);
        $article->tags()->attach($tag);
    }

    $this->get(route('insights.index', ['tag' => $tag->slug]))
        ->assertOk()
        ->assertViewHas('insights', fn ($insights) => $insights->total() === 13 && str_contains($insights->nextPageUrl(), 'tag=konstitusi'))
        ->assertSee('name="tag" value="konstitusi"', false);

    $this->get(route('insights.index', ['tag' => $tag->slug, 'page' => 2, 'view' => 'list']))
        ->assertOk()
        ->assertViewHas('insights', fn ($insights) => $insights->count() === 1 && $insights->total() === 13);
});

test('published insight index and detail pages render', function () {
    $category = InsightCategory::query()->create([
        'name' => 'Edulaw Insight',
        'slug' => 'edulaw-insight',
        'is_active' => true,
    ]);

    $insight = Insight::query()->create([
        'insight_category_id' => $category->id,
        'title' => 'Membaca Hukum Secara Publik',
        'slug' => 'membaca-hukum-secara-publik',
        'excerpt' => 'Tulisan editorial tentang hukum publik.',
        'content' => '<p>Konten editorial yang bisa dibuka oleh pembaca.</p>',
        'status' => 'published',
        'published_at' => now(),
        'reading_time' => 4,
    ]);

    $this->get(route('insights.index'))
        ->assertOk()
        ->assertSee('Membaca Hukum Secara Publik')
        ->assertSee('Editorial')
        ->assertSee('Artikel Terbit')
        ->assertSee('Bidang Hukum')
        ->assertSee('Ajukan Kolaborasi')
        ->assertSee(route('collaboration.index'), false)
        ->assertDontSee('Jelajahi Arsip')
        ->assertDontSee('Baca Editorial Terbaru')
        ->assertSee('Editorial Edulaw')
        ->assertSee('Semua tulisan');

    $html = $this->get(route('insights.show', $insight->slug))
        ->assertOk()
        ->assertSee('Membaca Hukum Secara Publik')
        ->assertSee('Tentang Artikel')
        ->assertDontSee('Bagikan Artikel')
        ->assertDontSee('article-aside', false)
        ->assertDontSee('md:grid-cols-2 lg:sticky', false)
        ->assertDontSee('lg:max-h-[calc(100vh-7rem)]', false)
        ->assertDontSee('lg:overflow-y-auto', false)
        ->assertDontSee('lg:overscroll-contain', false)
        ->assertDontSee('data-edulaw-share-group', false)
        ->assertSee(asset('images/hero/hero-edulaw.jpg'), false)
        ->assertSee('article-content edulaw-readable insight-article-body prose prose-slate max-w-none', false)
        ->assertDontSee('Editorial Terkait')
        ->getContent();

    expect($html)
        ->toContain('property="og:title" content="Membaca Hukum Secara Publik | Edulaw Project"')
        ->toContain('property="og:type" content="article"')
        ->toContain('property="og:url" content="'.route('insights.show', $insight->slug).'"')
        ->toContain('name="twitter:card" content="summary_large_image"')
        ->and(substr_count($html, 'Bagikan Artikel'))->toBe(0)
        ->and(substr_count((string) preg_replace('/<p id="article-citation">.*?<\/p>/s', '', $html), now()->locale('id')->translatedFormat('j F Y')))->toBe(2);
});

test('insight detail normalizes body headings and renders a useful article outline', function () {
    $category = InsightCategory::query()->create([
        'name' => 'Legal 101',
        'slug' => 'legal-101',
        'is_active' => true,
    ]);

    $insight = Insight::query()->create([
        'insight_category_id' => $category->id,
        'title' => 'Memahami Hierarki Peraturan',
        'slug' => 'memahami-hierarki-peraturan',
        'excerpt' => 'Panduan ringkas untuk membaca hubungan antartingkat peraturan perundang-undangan.',
        'content' => <<<'HTML'
            <p>Hierarki membantu pembaca memahami kedudukan setiap peraturan.</p>
            <h1>Dasar Hierarki</h1>
            <p>Bagian pertama.</p>
            <h2>Jenis Peraturan</h2>
            <h3>Peraturan Pelaksana</h3>
            <ul><li>Undang-undang</li><li>Peraturan pemerintah</li></ul>
            <ol><li>Identifikasi aturan</li><li>Bandingkan kedudukan</li></ol>
            HTML,
        'status' => 'published',
        'published_at' => now(),
        'reading_time' => 6,
    ]);

    $html = $this->get(route('insights.show', $insight->slug))
        ->assertOk()
        ->assertSee('Daftar Isi')
        ->assertSee('href="#dasar-hierarki"', false)
        ->assertSee('href="#jenis-peraturan"', false)
        ->assertDontSee('href="#peraturan-pelaksana"', false)
        ->assertSee('<h2 id="dasar-hierarki">Dasar Hierarki</h2>', false)
        ->assertSee('<h2 id="jenis-peraturan">Jenis Peraturan</h2>', false)
        ->assertSee('<h3 id="peraturan-pelaksana">Peraturan Pelaksana</h3>', false)
        ->getContent();

    expect(substr_count($html, '<h1'))
        ->toBe(1)
        ->and($html)
        ->not->toContain('<h1 id="dasar-hierarki">')
        ->and(strpos($html, 'Daftar Isi'))
        ->toBeLessThan(strpos($html, 'Tentang Artikel'));
});

test('insight detail hides the table of contents when the body has no h2', function () {
    $category = InsightCategory::query()->create([
        'name' => 'Edulaw Insight',
        'slug' => 'edulaw-insight',
        'is_active' => true,
    ]);

    $insight = Insight::query()->create([
        'insight_category_id' => $category->id,
        'title' => 'Artikel Tanpa Subbagian',
        'slug' => 'artikel-tanpa-subbagian',
        'content' => '<p>Artikel singkat tanpa subbagian tidak membutuhkan daftar isi.</p>',
        'status' => 'published',
        'published_at' => now(),
    ]);

    $this->get(route('insights.show', $insight->slug))
        ->assertOk()
        ->assertDontSee('id="article-toc-heading"', false)
        ->assertDontSee('class="article-toc', false);
});

test('insight detail renders safe fallbacks when all optional article data is empty', function () {
    $insight = Insight::query()->create([
        'title' => 'Editorial dengan Data Minimal',
        'slug' => 'editorial-dengan-data-minimal',
        'excerpt' => null,
        'content' => null,
        'cover_image' => null,
        'status' => 'draft',
        'published_at' => null,
        'reading_time' => null,
    ]);

    $insight->load(['categoryRelation', 'authors.user', 'tags', 'creator', 'reviewer']);

    $html = view('insights.show', [
        'insight' => $insight,
        'relatedInsights' => collect(),
    ])->render();

    expect($html)
        ->toContain('Editorial dengan Data Minimal')
        ->toContain('Belum dijadwalkan')
        ->toContain('1 menit baca')
        ->toContain('Editorial Edulaw Project menyajikan analisis hukum yang relevan, jernih, dan mudah dipahami.')
        ->toContain(asset('images/hero/hero-edulaw.jpg'))
        ->toContain('Tentang Artikel')
        ->not->toContain('Bagikan Artikel')
        ->not->toContain('data-edulaw-share-group')
        ->toContain('Edulaw Project')
        ->not->toContain('id="article-toc-heading"')
        ->not->toContain('Editorial Terkait')
        ->and(substr_count($html, '<h1'))
        ->toBe(1);

    $this->get(route('insights.show', $insight->slug))
        ->assertNotFound();
});

test('legacy insight slug redirects permanently to canonical slug', function () {
    $category = InsightCategory::query()->create([
        'name' => 'Edulaw Insight',
        'slug' => 'edulaw-insight',
        'is_active' => true,
    ]);

    $insight = Insight::query()->create([
        'insight_category_id' => $category->id,
        'title' => 'Work-Life Balance di Era Hustle Culture',
        'slug' => 'work-life-balance-di-era-hustle-culture-menakar-perlindungan-hukum-terhadap-hak-atas-kesehatan-mental',
        'excerpt' => 'Tulisan tentang perlindungan kesehatan mental.',
        'content' => '<p>Konten editorial tentang work-life balance.</p>',
        'status' => 'published',
        'published_at' => now(),
        'reading_time' => 5,
    ]);

    $this->get(route('insights.show', 'worklife-balance-di-era-hustle-culture-menakar-perlindungan-hukum-terhadap-hak-atas-kesehatan-mental'))
        ->assertStatus(301)
        ->assertRedirect(route('insights.show', $insight->slug));
});

test('most read insights are ordered by page visits from the last 30 days', function () {
    $category = InsightCategory::query()->create([
        'name' => 'Opini Publik',
        'slug' => 'opini-publik',
        'is_active' => true,
    ]);

    foreach (range(1, 6) as $position) {
        Insight::query()->create([
            'insight_category_id' => $category->id,
            'title' => "Editorial Terbaru Tanpa Kunjungan {$position}",
            'slug' => "editorial-terbaru-tanpa-kunjungan-{$position}",
            'content' => '<p>Editorial terbaru tanpa kunjungan.</p>',
            'status' => 'published',
            'published_at' => now()->subMinutes($position),
        ]);
    }

    foreach (range(1, 5) as $position) {
        Insight::query()->create([
            'insight_category_id' => $category->id,
            'title' => "Editorial Cadangan Pilihan {$position}",
            'slug' => "editorial-cadangan-pilihan-{$position}",
            'content' => '<p>Editorial cadangan pilihan editor.</p>',
            'status' => 'published',
            'published_at' => now()->subDays($position),
        ]);
    }

    $lessRead = Insight::query()->create([
        'insight_category_id' => $category->id,
        'title' => 'Editorial Lebih Sedikit Dibaca',
        'slug' => 'editorial-lebih-sedikit-dibaca',
        'content' => '<p>Editorial lebih sedikit dibaca.</p>',
        'status' => 'published',
        'published_at' => now()->subDays(7),
    ]);

    $mostRead = Insight::query()->create([
        'insight_category_id' => $category->id,
        'title' => 'Editorial Paling Banyak Dibaca',
        'slug' => 'editorial-paling-banyak-dibaca',
        'content' => '<p>Editorial paling banyak dibaca.</p>',
        'status' => 'published',
        'published_at' => now()->subDays(8),
    ]);

    foreach ([[$lessRead, 2], [$mostRead, 4]] as [$insight, $visits]) {
        foreach (range(1, $visits) as $index) {
            PageVisit::query()->create([
                'visitor_id' => "reader-{$insight->id}-{$index}",
                'method' => 'GET',
                'path' => "insight/{$insight->slug}",
                'full_url' => route('insights.show', $insight->slug),
                'route_name' => 'insights.show',
                'status_code' => 200,
                'visited_at' => now(),
            ]);
        }
    }

    $response = $this->get(route('insights.index'))
        ->assertOk()
        ->assertSee('Paling banyak dibaca');

    $html = $response->getContent();

    expect($html)
        ->toContain('data-most-read-item')
        ->toContain('Editorial Paling Banyak Dibaca')
        ->toContain('Editorial Lebih Sedikit Dibaca');

    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
    $mostReadItems = collect((new DOMXPath($document))->query('//*[@data-most-read-item]'))
        ->map(fn (DOMNode $node): string => trim($node->textContent))
        ->values();

    expect($mostReadItems[0])
        ->toContain('Editorial Paling Banyak Dibaca')
        ->and($mostReadItems[1])->toContain('Editorial Lebih Sedikit Dibaca');

    $response
        ->assertViewHas('popularInsights', function ($insights) use ($mostRead, $lessRead): bool {
            return $insights->pluck('id')->all() === [$mostRead->id, $lessRead->id];
        });
});

test('most read section renders five visited insights', function () {
    $category = InsightCategory::query()->create([
        'name' => 'Opini Publik',
        'slug' => 'opini-publik',
        'is_active' => true,
    ]);

    foreach (range(1, 6) as $position) {
        Insight::query()->create([
            'insight_category_id' => $category->id,
            'title' => "Editorial Terbaru Non-Ranking {$position}",
            'slug' => "editorial-terbaru-non-ranking-{$position}",
            'content' => '<p>Editorial terbaru non-ranking.</p>',
            'status' => 'published',
            'published_at' => now()->subMinutes($position),
        ]);
    }

    foreach (range(1, 5) as $position) {
        Insight::query()->create([
            'insight_category_id' => $category->id,
            'title' => "Editorial Cadangan Non-Ranking {$position}",
            'slug' => "editorial-cadangan-non-ranking-{$position}",
            'content' => '<p>Editorial cadangan non-ranking.</p>',
            'status' => 'published',
            'published_at' => now()->subDays($position),
        ]);
    }

    $insights = collect(range(1, 5))->map(function (int $position) use ($category): Insight {
        $insight = Insight::query()->create([
            'insight_category_id' => $category->id,
            'title' => "Most Read Editorial {$position}",
            'slug' => "most-read-editorial-{$position}",
            'content' => "<p>Most read editorial {$position}.</p>",
            'status' => 'published',
            'published_at' => now()->subDays($position + 6),
        ]);

        PageVisit::query()->create([
            'visitor_id' => "most-read-reader-{$position}",
            'method' => 'GET',
            'path' => "insight/{$insight->slug}",
            'full_url' => route('insights.show', $insight->slug),
            'route_name' => 'insights.show',
            'status_code' => 200,
            'visited_at' => now(),
        ]);

        return $insight;
    });

    $response = $this->get(route('insights.index'))->assertOk();

    $insights->each(fn (Insight $insight) => $response->assertSee($insight->title));

    expect(substr_count($response->getContent(), 'data-most-read-item'))->toBe(5);
});

test('published insight without publish date remains hidden', function () {
    $category = InsightCategory::query()->create([
        'name' => 'Edulaw Insight',
        'slug' => 'edulaw-insight',
        'is_active' => true,
    ]);

    $insight = Insight::query()->create([
        'insight_category_id' => $category->id,
        'title' => 'Tulisan Belum Bertanggal',
        'slug' => 'tulisan-belum-bertanggal',
        'content' => '<p>Belum memiliki tanggal publikasi.</p>',
        'status' => 'published',
        'published_at' => null,
    ]);

    $this->get(route('insights.show', $insight->slug))
        ->assertNotFound();
});

test('editorial index excludes drafts and keeps category and search filters', function () {
    $firstCategory = InsightCategory::query()->create([
        'name' => 'Legal 101',
        'slug' => 'legal-101',
        'is_active' => true,
    ]);
    $secondCategory = InsightCategory::query()->create([
        'name' => 'Law & Governance',
        'slug' => 'law-governance',
        'is_active' => true,
    ]);

    $matching = Insight::query()->create([
        'insight_category_id' => $firstCategory->id,
        'title' => 'Panduan Hak Warga Negara',
        'slug' => 'panduan-hak-warga-negara',
        'content' => '<p>Penjelasan hak warga negara.</p>',
        'status' => 'published',
        'published_at' => now(),
    ]);
    $other = Insight::query()->create([
        'insight_category_id' => $secondCategory->id,
        'title' => 'Tata Kelola Pemerintahan',
        'slug' => 'tata-kelola-pemerintahan',
        'content' => '<p>Analisis tata kelola.</p>',
        'status' => 'published',
        'published_at' => now()->subMinute(),
    ]);
    Insight::query()->create([
        'insight_category_id' => $firstCategory->id,
        'title' => 'Editorial Masih Draft',
        'slug' => 'editorial-masih-draft',
        'content' => '<p>Belum terbit.</p>',
        'status' => 'draft',
    ]);

    $this->get(route('insights.index', ['category' => $firstCategory->slug]))
        ->assertMovedPermanently()
        ->assertRedirect(route('insights.categories.show', 'legal-101'));

    $this->get(route('insights.categories.show', 'legal-101'))
        ->assertOk()
        ->assertViewHas('insights', fn ($insights) => $insights->pluck('id')->all() === [$matching->id]);

    $this->get(route('insights.index', ['q' => 'Tata Kelola']))
        ->assertOk()
        ->assertViewHas('insights', fn ($insights) => $insights->pluck('id')->all() === [$other->id]);
});

test('editorial archive pagination remains available', function () {
    $category = InsightCategory::query()->create([
        'name' => 'Edulaw Insight',
        'slug' => 'edulaw-insight',
        'is_active' => true,
    ]);

    foreach (range(1, 14) as $position) {
        Insight::query()->create([
            'insight_category_id' => $category->id,
            'title' => "Editorial Arsip {$position}",
            'slug' => "editorial-arsip-{$position}",
            'content' => '<p>Konten arsip.</p>',
            'status' => 'published',
            'published_at' => now()->subMinutes($position),
        ]);
    }

    $this->get(route('insights.index', ['archive' => 'latest', 'page' => 2]))
        ->assertOk()
        ->assertSee('Halaman 2 dari 2')
        ->assertSee('aria-label="Navigasi halaman arsip"', false)
        ->assertSee('class="mt-7 flex flex-wrap items-center justify-center gap-2"', false)
        ->assertSee('#insight-archive', false)
        ->assertViewHas('insights', fn ($insights) => $insights->perPage() === 12
            && $insights->currentPage() === 2
            && $insights->count() === 2);
});

test('editorial archive supports publication sorting', function () {
    $category = InsightCategory::query()->create([
        'name' => 'Edulaw Insight',
        'slug' => 'edulaw-insight',
        'is_active' => true,
    ]);

    $newest = Insight::query()->create([
        'insight_category_id' => $category->id,
        'title' => 'Editorial Paling Baru',
        'slug' => 'editorial-paling-baru',
        'content' => '<p>Konten terbaru.</p>',
        'status' => 'published',
        'published_at' => now(),
    ]);
    $oldest = Insight::query()->create([
        'insight_category_id' => $category->id,
        'title' => 'Editorial Paling Lama',
        'slug' => 'editorial-paling-lama',
        'content' => '<p>Konten terdahulu.</p>',
        'status' => 'published',
        'published_at' => now()->subWeek(),
    ]);

    $response = $this->get(route('insights.index', [
        'archive' => 'latest',
        'sort' => 'oldest',
    ]))->assertOk()
        ->assertDontSee('data-featured-editorial', false);

    $response->assertViewHas('insights', fn ($insights): bool => $insights->pluck('id')->all() === [$oldest->id, $newest->id]);
});

test('the front page shows each article once and leaves the full list to the archive', function () {
    $articles = collect(range(1, 3))->map(fn (int $position) => Insight::query()->create([
        'title' => "Tulisan Uji {$position}",
        'slug' => "tulisan-uji-{$position}",
        'content' => '<p>Konten.</p>',
        'status' => 'published',
        'published_at' => now()->subMinutes($position),
    ]));

    $this->get(route('insights.index'))->assertOk()->assertDontSee('Paling banyak dibaca');

    foreach ($articles as $article) {
        PageVisit::query()->create([
            'visitor_id' => 'pembaca', 'method' => 'GET', 'path' => 'insight/'.$article->slug,
            'full_url' => route('insights.show', $article->slug), 'route_name' => 'insights.show',
            'status_code' => 200, 'visited_at' => now(),
        ]);
    }
    cache()->flush();
    $others = [$articles[1]->id, $articles[2]->id];

    $this->get(route('insights.index'))
        ->assertOk()
        ->assertSee('data-featured-editorial="'.$articles[0]->id.'"', false)
        ->assertSee('3 tulisan')
        ->assertViewHas('latestInsights', fn ($insights): bool => $insights->pluck('id')->all() === $others)
        ->assertDontSee('data-editorial-card', false)
        ->assertViewHas('popularInsights', fn ($insights): bool => $insights->pluck('id')->all() === $others);

    $this->get(route('insights.index', ['archive' => 'latest']))
        ->assertOk()
        ->assertDontSee('data-featured-editorial', false)
        ->assertViewHas('insights', fn ($insights): bool => $insights->pluck('id')->all() === $articles->pluck('id')->all());

    $this->get(route('insights.index', ['q' => 'Tulisan Uji']))
        ->assertOk()
        ->assertDontSee('data-featured-editorial', false)
        ->assertViewHas('insights', fn ($insights): bool => $insights->total() === 3);
});

test('ranking counts only successful past visits and keeps five published articles', function () {
    $articles = collect(range(1, 7))->map(fn (int $i) => Insight::query()->create([
        'title' => "Ranking Article {$i}", 'slug' => "ranking-article-{$i}",
        'content' => '<p>Ranking test</p>', 'status' => 'published',
        'published_at' => now()->subYear()->subMinutes($i),
    ]));
    $visit = fn ($article, $time, int $status = 200) => PageVisit::query()->create([
        'visitor_id' => 'ranking-reader', 'method' => 'GET', 'path' => 'insight/'.$article->slug,
        'full_url' => route('insights.show', $article->slug), 'route_name' => 'insights.show',
        'status_code' => $status, 'visited_at' => $time,
    ]);
    $articles->each(fn ($article) => $visit($article, now()));
    foreach (range(1, 7) as $i) {
        $visit($articles[3], now()->subMonths(2));
    }
    foreach (range(1, 10) as $i) {
        $visit($articles[4], now()->addDay());
        $visit($articles[5], now(), 404);
    }

    $response = $this->get(route('insights.index'))->assertOk()
        ->assertViewHas('popularInsights', fn ($items): bool => $items->count() === 5
            && $items->first()->id === $articles[3]->id
            && $items->first()->visit_count === 8
            && $items->skip(1)->every(fn ($item): bool => $item->visit_count === 1));
    expect(substr_count($response->getContent(), 'data-most-read-item'))->toBe(5);
});

test('the front page groups older articles by legal field and brings back archive picks', function () {
    $make = fn (string $slug, $date) => Insight::query()->create([
        'title' => 'Tulisan '.$slug, 'slug' => $slug, 'content' => '<p>Isi.</p>',
        'status' => 'published', 'published_at' => $date,
    ]);
    foreach (range(1, 5) as $i) {
        $make('baru-'.$i, now()->subMinutes($i));
    }
    $field = LegalField::query()->updateOrCreate(['slug' => 'pidana'], ['name' => 'Pidana', 'is_active' => true]);
    $inField = $make('pidana-lama', now()->subDays(10));
    $inField->legalFields()->attach($field);
    $old = $make('arsip-lama', now()->subYear());
    $draft = $make('arsip-draf', now()->subYear());
    $draft->update(['status' => 'draft']);

    $this->get(route('insights.index'))->assertOk()
        ->assertViewHas('latestInsights', fn ($items): bool => $items->count() === 3)
        ->assertViewHas('fieldColumns', fn ($columns): bool => $columns->count() === 1 && $columns[0]['article']->is($inField))
        ->assertViewHas('archivePicks', fn ($items): bool => $items->pluck('id')->all() === [$old->id])
        ->assertSee('Dari arsip');

    // Bidang yang satu-satunya tulisannya sudah tampil di atas tetap muncul.
    $second = LegalField::query()->updateOrCreate(['slug' => 'pemilu'], ['name' => 'Pemilu', 'is_active' => true]);
    Insight::query()->where('slug', 'baru-1')->first()->legalFields()->attach($second);
    $this->get(route('insights.index'))->assertOk()
        ->assertViewHas('fieldColumns', fn ($columns): bool => $columns->pluck('article.slug')->sort()->values()->all() === ['baru-1', 'pidana-lama']);
});

test('the latest articles show their whole summary below the title and photo', function () {
    $summary = trim(str_repeat('Ringkasan utuh tulisan terbaru. ', 9));
    foreach (['utama', 'terbaru'] as $minutes => $slug) {
        Insight::query()->create([
            'title' => 'Tulisan '.$slug, 'slug' => $slug, 'content' => '<p>Isi.</p>', 'excerpt' => $summary,
            'status' => 'published', 'published_at' => now()->subMinutes($minutes + 1),
        ]);
    }

    $this->get(route('insights.index'))->assertOk()
        ->assertSeeInOrder(['Terbaru', 'entry-below', 'Tulisan terbaru', $summary], false);
});

test('the article page lists other writing by the same author without repeating related articles', function () {
    $author = Author::query()->create(['name' => 'Penulis Rutin', 'slug' => 'penulis-rutin', 'is_active' => true, 'bio' => 'Peneliti hukum tata negara.']);
    foreach (range(1, 8) as $i) {
        Insight::query()->create([
            'title' => 'Karya '.$i, 'slug' => 'karya-'.$i, 'content' => '<p>Isi.</p>',
            'status' => 'published', 'published_at' => now()->subDays($i),
        ])->authors()->attach($author, ['author_order' => 1, 'role' => 'Author']);
    }

    $this->get(route('insights.show', 'karya-1'))->assertOk()
        ->assertSee('Tulisan lain Penulis Rutin')
        ->assertDontSee('<p>Peneliti hukum tata negara.</p>', false)
        ->assertViewHas('authorInsights', fn ($items): bool => $items->pluck('slug')->all() === ['karya-6', 'karya-7', 'karya-8']);
});
