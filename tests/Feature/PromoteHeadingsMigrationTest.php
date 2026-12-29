<?php

use App\Models\Insight;

test('baris tebal menjadi subjudul tanpa mengubah kata', function () {
    $before = '<p>Pembuka <strong>Catatan Kritis</strong> di tengah kalimat.</p>'
        .'<p dir="ltr"><strong>Catatan Kritis</strong></p><p>Isi.</p>'
        .'<p style="text-align: justify;"><strong>Negara Tidak Lagi <em>Hanya</em>&nbsp;Menjadi Regulator </strong></p><p>Isi.</p>'
        .'<p>Penutup</p><p><strong>Tegasan lain</strong></p><p><strong>Penutup</strong></p><p>Akhir.</p>';
    $insight = Insight::query()->create([
        'title' => 'PP 24', 'status' => 'published', 'published_at' => now(), 'content' => $before,
        'slug' => 'negara-sebagai-aktor-utama-dalam-tata-kelola-ekspor-sda-strategis-membaca-pp-no-24-tahun-2026',
    ]);
    $updatedAt = $insight->fresh()->updated_at;
    $migration = require database_path('migrations/2026_12_29_000005_promote_bold_lines_to_headings.php');

    $migration->up();
    $migration->up();
    $after = $insight->fresh();

    expect($after->content)
        ->toContain('<h2>Catatan Kritis</h2><p>Isi.</p>')
        ->toContain('<h2>Negara Tidak Lagi <em>Hanya</em>&nbsp;Menjadi Regulator</h2>')
        ->toContain('<p>Penutup</p><p><strong>Tegasan lain</strong></p><h2>Penutup</h2>')
        ->toContain('<strong>Catatan Kritis</strong> di tengah kalimat.')
        ->and(preg_replace('/\s+/', '', strip_tags($after->content)))->toBe(preg_replace('/\s+/', '', strip_tags($before)))
        ->and($after->updated_at->equalTo($updatedAt))->toBeTrue();
});
