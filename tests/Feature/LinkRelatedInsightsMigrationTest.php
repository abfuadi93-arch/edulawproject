<?php

use App\Models\Insight;

test('kata yang disetujui menjadi tautan tanpa mengubah teks', function () {
    $make = fn (string $slug, string $content, string $status = 'published') => Insight::query()->create([
        'title' => $slug, 'slug' => $slug, 'content' => $content, 'status' => $status, 'published_at' => now(),
    ]);
    $pad = str_repeat(' kalimat pengisi yang panjang', 8);
    $before = '<p>hak subjek data pribadi</p><blockquote><p>subjek data pribadi'.$pad.'</p></blockquote>'
        .'<ol><li><p>Hak <a href="https://x.test">subjek data pribadi</a><sup>1</sup> dan <em>subjek data pribadi</em>, lalu subjek data pribadi'.$pad.'</p></li></ol>'
        .'<p>Pengendali data pribadi'.$pad.'</p>';
    $source = $make('pp-no-33-tahun-2026-dan-penguatan-rezim-pelindungan-data-pribadi-di-indonesia-dari-persetujuan-formal-menuju-tata-kelola-data-yang-akuntabel', $before);
    $make('mengurai-hak-serta-alasan-penamaan-subjek-data-pribadi', '<p>Isi.</p>');
    $make('apa-siapa-dan-bagaimana-kewajiban-pengendali-data-pribadi', '<p>Isi.</p>', 'draft');
    $updatedAt = $source->fresh()->updated_at;
    $migration = require database_path('migrations/2026_12_29_000006_link_related_insights_in_text.php');

    $migration->up();
    $migration->up();
    $after = $source->fresh();

    expect($after->content)
        ->toBe(str_replace('<em>subjek data pribadi</em>', '<em><a href="https://edulawproject.id/insight/mengurai-hak-serta-alasan-penamaan-subjek-data-pribadi">subjek data pribadi</a></em>', $before))
        ->and($after->updated_at->equalTo($updatedAt))->toBeTrue();
});
