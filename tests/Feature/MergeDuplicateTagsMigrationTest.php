<?php

use App\Models\Insight;
use App\Models\Publication;
use App\Models\Tag;

test('tag kembar digabung tanpa kehilangan artikel maupun publikasi', function () {
    $keep = Tag::query()->create(['name' => 'Tap MPR', 'slug' => 'tap-mpr']);
    $twin = Tag::query()->create(['name' => 'TAP MPR', 'slug' => 'tap-mpr-2']);
    $lonely = Tag::query()->create(['name' => 'Pidana', 'slug' => 'pidana']);
    $both = Insight::query()->create(['title' => 'Dua', 'slug' => 'dua', 'status' => 'published']);
    $one = Insight::query()->create(['title' => 'Satu', 'slug' => 'satu', 'status' => 'published']);
    $publication = Publication::query()->create(['title' => 'Riset', 'slug' => 'riset', 'status' => 'published']);
    $both->tags()->attach([$keep->id, $twin->id]);
    $one->tags()->attach($twin);
    $publication->tags()->attach($twin);

    $migration = require database_path('migrations/2026_12_29_000002_merge_duplicate_tags.php');
    $migration->up();
    $migration->up();

    expect(Tag::query()->orderBy('id')->pluck('name', 'slug')->all())->toBe(['tap-mpr' => 'TAP MPR', 'pidana' => 'Pidana'])
        ->and($both->tags()->pluck('tags.id')->all())->toBe([$keep->id])
        ->and($one->tags()->pluck('tags.id')->all())->toBe([$keep->id])
        ->and($publication->tags()->pluck('tags.id')->all())->toBe([$keep->id])
        ->and($lonely->fresh())->not->toBeNull();
});
