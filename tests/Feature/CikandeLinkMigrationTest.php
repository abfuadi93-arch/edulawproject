<?php

use App\Filament\Resources\Insights\InsightResource;
use App\Models\Insight;

test('hanya tautan rusak dan kutipan yang keliru yang diganti', function () {
    $html = '<p>Lihat <a href="https://peraturan.bpk.go.id/x">PMK</a>. <a href="%s">Kepala Desa Cikande</a> Permai, Dayari, mengungkap “Dana Desa yang biasanya mencapai Rp1,8 miliar kini hanya tersisa Rp372 juta.” Muhamad Aopidi: “Dana sebesar itu jelas tidak cukup,” ujarnya.</p>';
    $insight = Insight::query()->create([
        'title' => 'Dana Desa', 'status' => 'published', 'published_at' => now(),
        'slug' => 'pemangkasan-dana-desa-untuk-kopdes-membaca-pergeseran-prioritas-pembangunan-desa',
        'content' => sprintf(str_replace('%s', '%1$s', $html), 'https://Dana%20Desa%20Dipangkas%2080%%20Untuk%20KDMP,%20Pembangunan%20Desa%20Terhenti%20di%20Banyak%20Wilayah%20-%20MINAKONEWS'),
    ]);
    $updatedAt = $insight->fresh()->updated_at;
    $migration = require database_path('migrations/2026_12_29_000004_fix_cikande_source_link.php');

    $migration->up();
    $migration->up();

    expect($insight->fresh()->content)->toBe(str_replace(['%s', '“Dana Desa yang', 'Rp372 juta.”'], ['https://minakonews.com/dana-desa-dipangkas-80-untuk-kdmp-pembangunan-desa-terhenti-di-banyak-wilayah/', 'bahwa Dana Desa yang', 'Rp372 juta.'], $html))
        ->and($insight->fresh()->updated_at->equalTo($updatedAt))->toBeTrue();
});

test('ringkasan otomatis tidak melebihi batasnya sendiri', function () {
    expect(mb_strlen(InsightResource::excerptFromContent('<p>'.str_repeat('hukum tata negara ', 40).'</p>', 180)))->toBeLessThanOrEqual(180);
});
