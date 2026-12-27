<?php

use App\Models\Author;
use App\Models\Insight;
use App\Models\Multimedia;
use App\Models\Opportunity;
use App\Models\Program;
use App\Models\Publication;
use App\Support\InsightAdsEligibility;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

const ADSENSE_SCRIPT = 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-7017591389930348';

test('only indexable published article bodies at the configured threshold load AdSense', function () {
    $article = Insight::create([
        'title' => 'Artikel panjang', 'slug' => 'artikel-panjang',
        'content' => '<p>'.str_repeat('hukum ', 500).'</p>',
        'status' => 'published', 'published_at' => now()->subDay(),
    ]);
    $response = $this->get(route('insights.show', $article->slug))->assertOk()
        ->assertSee(ADSENSE_SCRIPT, false)
        ->assertSee('<meta name="google-adsense-account" content="ca-pub-7017591389930348">', false);
    $html = $response->getContent();
    expect(substr_count($html, ADSENSE_SCRIPT))->toBe(1)
        ->and(strpos($html, "gtag('consent', 'default'"))->toBeLessThan(strpos($html, ADSENSE_SCRIPT))
        ->and($html)->toContain("ad_storage: 'denied'", 'AW-18363951755');

    $this->get(route('insights.show', [$article->slug, 'preview' => 1]))->assertOk()
        ->assertSee('noindex,follow')->assertDontSee(ADSENSE_SCRIPT, false);
    $this->get(route('insights.show', [$article->slug, 'page' => 2]))->assertOk()->assertDontSee(ADSENSE_SCRIPT, false);
    config(['adsense.minimum_article_words' => 501]);
    $this->get(route('insights.show', $article->slug))->assertOk()->assertDontSee(ADSENSE_SCRIPT, false);
});

test('short body does not qualify through footnotes excerpts or related articles', function () {
    $uuid = (string) Str::uuid();
    $body = '<p>'.str_repeat('hukum ', 499).'<sup data-footnote-id="'.$uuid.'">1</sup></p>';
    $article = Insight::create([
        'title' => 'Artikel pendek', 'slug' => 'artikel-pendek', 'content' => $body,
        'excerpt' => str_repeat('ringkasan ', 500), 'status' => 'published', 'published_at' => now()->subDay(),
    ]);
    $article->footnotes()->create(['uuid' => $uuid, 'content' => str_repeat('rujukan ', 600), 'sort_order' => 1]);
    expect(InsightAdsEligibility::bodyWordCount($body))->toBe(499)
        ->and(InsightAdsEligibility::bodyWordCount('<p>Satu</p><p>dua</p>'))->toBe(2)
        ->and(InsightAdsEligibility::bodyWordCount('<p>hukum</p><section role="doc-endnotes">'.str_repeat('sumber ', 600).'</section>'))->toBe(1);
    $this->get(route('insights.show', $article->slug))->assertOk()->assertDontSee(ADSENSE_SCRIPT, false);
    $article->update(['content' => '<p>Tipis.</p>']);
    $this->get(route('insights.show', $article->slug))->assertOk()->assertSee('noindex,follow')->assertDontSee(ADSENSE_SCRIPT, false);
});

test('all other public page types omit ads but keep account metadata', function () {
    $opportunity = Opportunity::create([
        'title' => 'Peluang', 'slug' => 'peluang-iklan', 'type' => 'fellowship',
        'status' => 'open', 'deadline' => now()->addDays(10), 'application_link' => 'https://example.test/daftar',
    ]);
    foreach (['/', '/search', '/search?q=hukum', '/multimedia', '/opportunities/'.$opportunity->slug, '/insight', '/insight/kategori/legal-101', '/program/archive', '/program', '/riset-publikasi', '/tentang', '/kontak', '/kolaborasi', '/kebijakan-privasi', '/syarat-ketentuan', '/standar-editorial', '/kebijakan-koreksi'] as $url) {
        $this->get($url)->assertOk()->assertDontSee(ADSENSE_SCRIPT, false)->assertSee('name="google-adsense-account"', false);
    }
    $this->get('/halaman-tidak-ada-iklan')->assertNotFound()->assertDontSee(ADSENSE_SCRIPT, false)->assertSee('name="google-adsense-account"', false);
});

test('draft scheduled video and error layouts do not opt in', function () {
    foreach (['draft', 'scheduled'] as $kind) {
        $article = Insight::create([
            'title' => $kind, 'slug' => $kind.'-iklan', 'content' => str_repeat('hukum ', 600),
            'status' => $kind === 'draft' ? 'draft' : 'published',
            'published_at' => $kind === 'draft' ? null : now()->addDay(),
        ]);
        $this->get(route('insights.show', $article->slug))->assertNotFound()->assertDontSee(ADSENSE_SCRIPT, false);
    }
    $video = Multimedia::create([
        'title' => 'Video', 'type' => 'video', 'platform' => 'youtube',
        'media_url' => 'https://youtu.be/2ATZEA_sqdQ', 'description' => str_repeat('ringkasan ', 600), 'status' => 'published',
    ]);
    $this->get(route('multimedia.show', $video->slug))->assertOk()->assertDontSee(ADSENSE_SCRIPT, false);
    $this->view('errors.500')->assertDontSee(ADSENSE_SCRIPT, false);
    // A noindex view vetoes even an accidentally supplied explicit flag.
    $this->view('errors.404', ['showAds' => true])->assertDontSee(ADSENSE_SCRIPT, false);
});

test('HTTP error responses never load AdSense', function () {
    config(['app.debug' => false]);
    Route::get('/_test-ad-error/{status}', fn (int $status) => abort($status));
    foreach ([403, 404, 419, 429, 500, 503] as $status) {
        $this->get('/_test-ad-error/'.$status)->assertStatus($status)->assertDontSee(ADSENSE_SCRIPT, false);
    }
});

test('other detail pages do not opt in even with long descriptions', function () {
    $publication = Publication::create([
        'title' => 'Publikasi tanpa iklan', 'slug' => 'publikasi-tanpa-iklan',
        'description' => str_repeat('riset ', 600), 'status' => 'published', 'published_at' => now()->subDay(),
    ]);
    $program = Program::create([
        'name' => 'Program tanpa iklan', 'slug' => 'program-tanpa-iklan',
        'description' => str_repeat('diskusi ', 600), 'publication_status' => 'published',
        'status' => 'upcoming', 'event_date' => now()->addWeek(),
    ]);
    $author = Author::create([
        'name' => 'Penulis Publik', 'slug' => 'penulis-publik-iklan', 'is_active' => true,
    ]);
    foreach ([
        route('publications.show', $publication->slug),
        route('programs.show', $program->slug),
        route('profiles.show', $author->slug),
    ] as $url) {
        $this->get($url)->assertOk()->assertDontSee(ADSENSE_SCRIPT, false)
            ->assertSee('name="google-adsense-account"', false);
    }
});
