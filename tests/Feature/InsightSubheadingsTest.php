<?php

use App\Models\Insight;
use App\Support\ArticleContent;

test('subjudul disisipkan sebelum paragraf yang tepat tanpa mengubah isi', function () {
    $make = fn (string $slug, string $content) => Insight::query()->create([
        'title' => $slug, 'slug' => $slug, 'content' => $content, 'status' => 'published', 'published_at' => now(),
    ]);
    $before = '<p>Pembuka.</p><p dir="ltr">Dekolonisasi juga&nbsp;berhubungan erat dengan <em>relasi kuasa</em> antara.</p>'
        .'<p><strong>Ilmu Sosial Profetik sebagai Basis Ilmu Hukum Profetik</strong></p><p>Isi.</p>';
    $insight = $make('dekolonisasi-ilmu-hukum-menakar-ilmu-hukum-profetik-sebagai-paradigma-pembebasan', $before);
    $edited = $make('where-law-ends-tyranny-begins', '<h2>Milik editor</h2><p>Kutipan ini berasal dari Two Treatises of Government karya John Locke.</p>');
    $updatedAt = $insight->fresh()->updated_at;
    $migration = require database_path('migrations/2026_12_29_000007_add_subheadings_to_insights.php');

    $migration->up();
    $migration->up();

    expect($insight->fresh()->content)->toBe('<p>Pembuka.</p><h2>Watak Kolonial dalam Hukum Indonesia</h2>'."\n"
        .'<p dir="ltr">Dekolonisasi juga&nbsp;berhubungan erat dengan <em>relasi kuasa</em> antara.</p>'
        .'<h2>Ilmu Sosial Profetik sebagai Basis Ilmu Hukum Profetik</h2><p>Isi.</p>')
        ->and($insight->fresh()->updated_at->equalTo($updatedAt))->toBeTrue()
        ->and($edited->fresh()->content)->not->toContain('Apa yang Dimaksud');
});

test('bagian utama selalu tampil sebagai h2 dan urutan tingkatnya terjaga', function () {
    $levels = fn (string $html): array => array_column(ArticleContent::prepare($html)['headings'], 'level');

    expect($levels('<h4>A</h4><p>x</p><h4>B</h4>'))->toBe([2, 2])
        ->and($levels('<h3>A</h3><h4>B</h4><h3>C</h3>'))->toBe([2, 3, 2])
        ->and($levels('<h2>A</h2><h3>B</h3>'))->toBe([2, 3])
        ->and($levels('<h1>A</h1><h2>B</h2>'))->toBe([2, 2]);
});
