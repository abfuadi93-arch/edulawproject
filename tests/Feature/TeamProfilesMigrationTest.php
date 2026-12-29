<?php

use App\Models\Author;
use App\Models\Publication;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('fills team profiles without overwriting edited ones and corrects names and the TAP MPR publication', function () {
    $author = fn (string $name, string $slug, array $attributes = []) => Author::query()->create(['name' => $name, 'slug' => $slug, 'is_active' => true, ...$attributes]);
    $azmi = $author('Azmi Fathu Rohman', 'azmi-fathu-rohman', ['bio' => 'Azmi Fathu Rohman adalah peneliti hukum yang memiliki minat.']);
    $edited = $author('Mely Noviyanti', 'mely-noviyanti', ['bio' => 'Ditulis sendiri.']);
    $mahmuda = $author('Siti Mahmudha', 'siti-mahmudha', ['position' => 'Senior Researcher']);
    $shadam = $author('Moh Shadam Taqiyyuddin Azka', 'moh-shadam-taqiyyuddin-azka', ['position' => 'Designer Grafis']);
    $fadlah = $author('Fadlah Nur', 'fadlah-nur');
    $zahra = $author('Siti Zahra', 'siti-zahra');
    $publication = Publication::query()->create([
        'title' => 'Menakar Ulang Kedudukan TAP MPR dalam Konstelasi Peraturan Perudang-Udangan Pasca Amandemen ',
        'slug' => 'menakar-ulang-kedudukan-tap-mpr-dalam-konstelasi-peraturan-perudang-udangan-pasca-amandemen',
        'status' => 'published', 'published_at' => '2026-06-01',
    ]);
    $publication->authors()->attach($zahra, ['author_order' => 1]);

    $migration = require database_path('migrations/2026_12_29_000008_update_team_profiles.php');
    $migration->up();
    $migration->up();

    expect($azmi->fresh()->bio)->toContain('Pillar Law Firm')
        ->and($edited->fresh()->bio)->toBe('Ditulis sendiri.')
        ->and($mahmuda->fresh())->name->toBe('Siti Mahmuda')->slug->toBe('siti-mahmuda')->bio->toStartWith('Siti Mahmuda')
        ->and($shadam->fresh()->position)->toBe('Desainer Grafis')
        ->and($fadlah->fresh()->bio)->toContain('tantiem')
        ->and($publication->fresh()->title)->toContain('Peraturan Perundang-Undangan Pasca')
        ->and($publication->fresh()->published_at->toDateString())->toBe('2025-06-01')
        ->and($publication->fresh()->authors->pluck('name')->all())->toBe(['Fadlah Nur', 'Nabilla Syifa Auliya', 'Siti Zahra']);

    $this->get('/profil/siti-mahmudha')->assertRedirect('/profil/siti-mahmuda');
    $this->get('/profil/siti-mahmuda')->assertOk();
    $this->get(route('about'))->assertOk()->assertDontSee('Nabilla Syifa Auliya');
    $this->get(route('publications.show', $publication->slug))->assertOk()->assertSee('Fadlah Nur, Nabilla Syifa Auliya, Siti Zahra');
});
