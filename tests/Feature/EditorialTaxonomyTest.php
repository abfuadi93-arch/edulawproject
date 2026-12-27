<?php

use App\Enums\ArticleType;
use App\Models\Insight;
use App\Models\LegalField;
use App\Models\Tag;
use App\Services\RelatedInsights;

function taxonomyInsight(string $slug, array $tags = [], int $daysAgo = 1, array $attributes = []): Insight
{
    $insight = Insight::query()->create(['title' => str($slug)->headline(), 'slug' => $slug, 'status' => 'published', 'published_at' => now()->subDays($daysAgo), ...$attributes]);
    $insight->tags()->sync(collect($tags)->map(fn (string $name): int => Tag::query()->firstOrCreate(['slug' => str($name)->slug()], ['name' => $name])->id));

    return $insight;
}

function relatedSlugs(Insight $insight): array
{
    return app(RelatedInsights::class)->for($insight->fresh(['tags', 'legalFields']))->pluck('slug')->all();
}

it('provides the eight approved fields and keeps new ones hidden', function () {
    expect(LegalField::query()->orderBy('sort_order')->pluck('name')->all())->toBe([
        'Tata Negara dan Administrasi', 'Pemilu', 'Pidana', 'Bisnis dan Persaingan', 'Teknologi dan Data',
        'Hukum Internasional', 'Teori dan Peradilan', 'Perdata dan Ketenagakerjaan',
    ])->and(LegalField::query()->where('is_active', true)->count())->toBe(0);
});

it('relates articles by shared tags before recency', function () {
    $article = taxonomyInsight('denda-kuhp', ['Pemidanaan', 'KUHP Baru']);
    taxonomyInsight('data-pribadi-terbaru', ['Pelindungan Data Pribadi'], 0);
    taxonomyInsight('pemaafan-hakim', ['Pemidanaan', 'KUHP Baru'], 300);
    taxonomyInsight('pidana-administratif', ['Pemidanaan'], 100);

    expect(relatedSlugs($article))->toBe(['pemaafan-hakim', 'pidana-administratif', 'data-pribadi-terbaru']);
});

it('gives a widely used tag less weight than a specific one', function () {
    $article = taxonomyInsight('utama', ['Mahkamah Konstitusi', 'Hak Konstitusional'], 9);
    foreach (range(1, 4) as $number) {
        taxonomyInsight("umum-{$number}", ['Mahkamah Konstitusi'], $number);
    }
    taxonomyInsight('spesifik', ['Hak Konstitusional'], 200);

    expect(relatedSlugs($article))->toBe(['spesifik', 'umum-1', 'umum-2']);
});

it('falls back to the same field and never relates drafts', function () {
    $field = LegalField::query()->where('slug', 'pidana')->value('id');
    $article = taxonomyInsight('tanpa-tag');
    $article->legalFields()->attach($field);
    taxonomyInsight('sebidang', [], 50)->legalFields()->attach($field);
    taxonomyInsight('draf', [], 0, ['status' => 'draft'])->legalFields()->attach($field);
    taxonomyInsight('lain', [], 0);

    expect(relatedSlugs($article))->toBe(['sebidang', 'lain']);
});

it('imports field, type and tags from approved rows without changing the article date', function () {
    $legal = taxonomyInsight('hukum', ['Putusan MK']);
    $reflection = taxonomyInsight('waisak');
    $invalid = taxonomyInsight('salah');
    Tag::query()->create(['name' => 'Kepastian Hukum', 'slug' => 'kepastian-hukum-2']);
    Insight::withoutTimestamps(fn () => $legal->forceFill(['updated_at' => '2026-01-01 00:00:00'])->save());
    $path = tempnam(sys_get_temp_dir(), 'peta');
    file_put_contents($path, "slug,usulan_bidang,jenis,tag,disetujui\nhukum,Pidana; Tata Negara dan Administrasi,Analisis,Kepastian Hukum; KUHP Baru,ya\nwaisak,,Refleksi,Keagamaan,ya\nsalah,Pidana,Opini,Korupsi,ya\n");

    $this->artisan('edulaw:apply-legal-fields', ['csv' => $path])->assertFailed();
    expect($legal->fresh()->article_type)->toBeNull()->and(Tag::query()->where('name', 'KUHP Baru')->exists())->toBeFalse();

    $this->artisan('edulaw:apply-legal-fields', ['csv' => $path, '--write' => true])->assertFailed();
    $legal->refresh();

    expect($legal->article_type)->toBe(ArticleType::Analysis)
        ->and($legal->legalFields()->pluck('slug')->sort()->values()->all())->toBe(['pidana', 'tata-negara'])
        ->and($legal->tags()->pluck('slug')->sort()->values()->all())->toBe(['kepastian-hukum-2', 'kuhp-baru'])
        ->and($legal->updated_at->toDateString())->toBe('2026-01-01')
        ->and($reflection->fresh()->article_type)->toBe(ArticleType::Reflection)
        ->and($reflection->legalFields()->count())->toBe(0)
        ->and($invalid->fresh()->article_type)->toBeNull();
});

it('accepts every row of the editorial map', function () {
    $lines = array_map(fn (string $line): array => str_getcsv($line, escape: ''), file(base_path('docs/klasifikasi/peta-editorial.csv'), FILE_IGNORE_NEW_LINES));
    $header = array_shift($lines);
    $path = tempnam(sys_get_temp_dir(), 'peta');
    $handle = fopen($path, 'w');
    fputcsv($handle, $header, escape: '');
    foreach ($lines as $line) {
        taxonomyInsight($line[0]);
        $line[array_key_last($line)] = 'ya';
        fputcsv($handle, $line, escape: '');
    }
    fclose($handle);

    $this->artisan('edulaw:apply-legal-fields', ['csv' => $path, '--write' => true])->assertSuccessful();
    expect(Insight::query()->whereNotNull('article_type')->count())->toBe(95)
        ->and(Insight::query()->doesntHave('tags')->count())->toBe(0)
        ->and(Insight::query()->doesntHave('legalFields')->count())->toBe(5);
});
