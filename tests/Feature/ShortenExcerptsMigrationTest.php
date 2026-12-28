<?php

use App\Models\Insight;
use App\Models\InsightContentRevision;

test('approved excerpts replace long ones without touching anything else', function () {
    $this->travelTo('2026-12-01 08:00:00');
    $long = str_repeat('Ringkasan lama. ', 25);
    $make = fn (string $slug, string $excerpt): Insight => Insight::query()->create(['title' => $slug, 'slug' => $slug, 'excerpt' => $excerpt, 'content' => '<p>Isi</p>', 'status' => 'published', 'published_at' => now()]);
    $target = $make('asas-legalitas-membatasi-kekuasaan-negara-dalam-hukum-pidana', $long);
    $edited = $make('tiga-fungsi-dpr-legislasi-anggaran-dan-pengawasan', 'Sudah dipendekkan editor.');
    $held = $make('kilas-singkat-seputar-administrative-penal-law', $long);
    $before = $target->fresh()->getAttributes();

    $this->travelTo('2026-12-28 12:00:00');
    $migration = require database_path('migrations/2026_12_28_000004_shorten_long_insight_excerpts.php');
    $migration->up();
    $migration->up();

    $after = $target->fresh();
    expect($after->excerpt)->toStartWith('Seseorang hanya dapat dipidana')
        ->and(collect($after->getAttributes())->except('excerpt')->all())->toBe(collect($before)->except('excerpt')->all())
        ->and($after->publicRevisionDate())->toBeNull()
        ->and($edited->fresh()->excerpt)->toBe('Sudah dipendekkan editor.')
        ->and(mb_strlen($held->fresh()->excerpt))->toBeGreaterThan(320)
        ->and(InsightContentRevision::query()->count())->toBe(1)
        ->and(InsightContentRevision::query()->first()->snapshot['article']['excerpt'])->toStartWith('Ringkasan lama.');
});
