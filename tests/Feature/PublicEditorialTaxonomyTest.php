<?php

use App\Enums\ArticleType;
use App\Models\Insight;
use App\Models\LegalField;

it('shows fields and types and combines their archive filters', function () {
    $field = LegalField::query()->where('slug', 'pidana')->firstOrFail();
    $field->update(['is_active' => true]);
    $article = Insight::query()->create([
        'title' => 'Artikel Pidana Pilihan', 'slug' => 'artikel-pidana-pilihan',
        'status' => 'published', 'published_at' => '2026-08-13 10:00:00',
        'article_type' => ArticleType::Analysis,
    ]);
    $article->legalFields()->attach($field);
    $other = Insight::query()->create([
        'title' => 'Dasar Pidana', 'slug' => 'dasar-pidana',
        'status' => 'published', 'published_at' => '2026-08-12 10:00:00',
        'article_type' => ArticleType::Basics,
    ]);
    $other->legalFields()->attach($field);

    $this->get('/insight?bidang=pidana&jenis=analisis&view=list')
        ->assertOk()->assertSee('Bidang Hukum')->assertSee('Jenis tulisan')
        ->assertViewHas('insights', fn ($items) => $items->pluck('id')->all() === [$article->id]);
    $this->get('/insight?bidang=pidana&jenis=refleksi')
        ->assertOk()->assertViewHas('insights', fn ($items) => $items->total() === 0);
    $this->get('/insight?jenis=tidak-valid')->assertNotFound();
    $this->get('/insight/'.$article->slug)->assertOk()
        ->assertSee('Jenis tulisan')->assertSee('Analisis')->assertSee('Bidang hukum')
        ->assertSee('13 Agustus 2026')->assertDontSee('13 August 2026');
    foreach (range(1, 4) as $i) {
        Insight::query()->create(['title' => "Pembuka {$i}", 'slug' => "pembuka-{$i}", 'status' => 'published', 'published_at' => now()->subHours($i)]);
    }
    $this->get('/')->assertOk()->assertSee('bidang=pidana', false);
});

it('uses Indonesian month names in search and renders the archive', function () {
    Insight::query()->create([
        'title' => 'Konstitusi Nusantara', 'slug' => 'konstitusi-nusantara',
        'status' => 'published', 'published_at' => '2026-08-13 10:00:00',
    ]);
    $this->get('/search?q=Konstitusi')->assertOk()->assertSee('13 Agustus 2026');
    $this->get('/insight')->assertOk();
});
