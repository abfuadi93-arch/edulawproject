<?php

use App\Models\Insight;
use App\Models\Tag;

test('migrasi tag menambah tanpa melepas tag lama dan aman dijalankan ulang', function () {
    $insight = Insight::query()->create([
        'title' => 'Mengenal KPU, Bawaslu, dan DKPP', 'slug' => 'mengenal-kpu-bawaslu-dan-dkpp-tiga-lembaga-dalam-penyelenggaraan-pemilu',
        'status' => 'published', 'published_at' => now(),
    ]);
    $old = Tag::query()->create(['name' => 'Penyelenggara Pemilu', 'slug' => 'penyelenggara-pemilu']);
    $kpu = Tag::query()->create(['name' => 'KPU', 'slug' => 'komisi pemilihan umum']);
    $insight->tags()->attach($old);
    $updatedAt = $insight->fresh()->updated_at;
    $migration = require database_path('migrations/2026_12_29_000001_add_mined_tags_to_insights.php');

    $migration->up();
    $migration->up();

    expect($insight->tags()->pluck('name')->sort()->values()->all())
        ->toBe(['Bawaslu', 'DKPP', 'KPU', 'Kode Etik', 'Pemilu', 'Penyelenggara Pemilu'])
        ->and($kpu->fresh()->slug)->toBe('kpu')
        ->and($insight->fresh()->updated_at->equalTo($updatedAt))->toBeTrue()
        ->and(Tag::query()->count())->toBe(6);
});
