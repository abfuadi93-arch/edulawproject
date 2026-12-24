<?php

use App\Models\Publication;
use App\Models\PublicationType;

test('featured publication uses a compact cover and clamped description', function () {
    Publication::query()->create([
        'title' => 'Publikasi Utama A4',
        'slug' => 'publikasi-utama-a4',
        'status' => 'published',
        'featured' => true,
        'cover_image' => 'publications/covers/missing-cover.jpg',
        'published_at' => now(),
    ]);

    $this->get(route('publications.index'))
        ->assertOk()
        ->assertSee('publication-feature', false)
        ->assertSee('publication-feature-cover', false)
        ->assertSee('channel-feature-summary', false)
        ->assertSee('data-repository-card', false);
});

test('publication catalog paginates grid and list views in complete sets of twelve', function (string $view) {
    foreach (range(1, 13) as $position) {
        Publication::query()->create([
            'title' => "Publikasi Katalog {$position}",
            'slug' => "publikasi-katalog-{$position}",
            'status' => 'published',
            'published_at' => now()->subMinutes($position),
        ]);
    }

    $this->get(route('publications.index', ['view' => $view]))
        ->assertOk()
        ->assertSee('aria-label="Navigasi halaman riset dan publikasi"', false)
        ->assertSee('class="mt-7 flex flex-wrap items-center justify-center gap-2"', false)
        ->assertSee('#publication-catalog', false)
        ->assertViewHas('publications', fn ($publications): bool => $publications->perPage() === 12
            && $publications->currentPage() === 1
            && $publications->count() === 12
            && $publications->total() === 13);

    $this->get(route('publications.index', ['view' => $view, 'page' => 2]))
        ->assertOk()
        ->assertViewHas('publications', fn ($publications): bool => $publications->perPage() === 12
            && $publications->currentPage() === 2
            && $publications->count() === 1);
})->with(['grid', 'list']);

test('publication copy and type filters only promise content that has been published', function () {
    $journal = PublicationType::query()->create(['name' => 'Artikel Jurnal', 'slug' => 'artikel-jurnal', 'is_active' => true]);
    $brief = PublicationType::query()->create(['name' => 'Policy Brief', 'slug' => 'policy-brief', 'is_active' => true]);
    Publication::query()->create(['title' => 'Jurnal Terbit', 'slug' => 'jurnal-terbit', 'status' => 'published', 'published_at' => now()->subDay(), 'publication_type_id' => $journal->id]);
    Publication::query()->create(['title' => 'Brief Draf', 'slug' => 'brief-draf', 'status' => 'draft', 'publication_type_id' => $brief->id]);

    $description = 'Kumpulan artikel jurnal karya tim Edulaw Project tentang hukum dan ketatanegaraan.';

    $this->get(route('publications.index'))
        ->assertOk()
        ->assertSee('<meta name="description" content="Kumpulan artikel jurnal karya tim Edulaw Project', false)
        ->assertSee($description)
        ->assertDontSee('naskah akademik')
        ->assertViewHas('publicationTypes', fn ($types): bool => $types->pluck('slug')->all() === ['artikel-jurnal']);

    $this->get(route('home'))->assertSee($description);
});
