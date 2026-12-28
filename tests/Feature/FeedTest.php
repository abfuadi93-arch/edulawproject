<?php

use App\Models\Author;
use App\Models\Insight;

test('the rss feed is valid and lists only published articles', function () {
    $author = Author::query()->create(['name' => 'Siti & Rekan', 'slug' => 'siti', 'is_active' => true, 'profile_type' => 'team']);
    $insight = Insight::query()->create(['title' => 'Hukum & Keadilan "Baru"', 'slug' => 'hukum-keadilan', 'excerpt' => '<p>Ringkasan &amp; konteks</p>', 'status' => 'published', 'published_at' => now()->subDay()]);
    $insight->authors()->sync([$author->id]);
    Insight::query()->create(['title' => 'Masih Draf', 'slug' => 'masih-draf', 'status' => 'draft']);

    $response = $this->get('/feed.xml')->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8');
    $feed = simplexml_load_string($response->getContent());

    expect($feed)->not->toBeFalse()
        ->and($feed->channel->item)->toHaveCount(1)
        ->and((string) $feed->channel->item[0]->title)->toBe('Hukum & Keadilan "Baru"')
        ->and((string) $feed->channel->item[0]->description)->toBe('Ringkasan & konteks')
        ->and((string) $feed->channel->item[0]->link)->toBe(route('insights.show', 'hukum-keadilan'))
        ->and((string) $feed->channel->item[0]->children('dc', true)->creator)->toBe('Siti & Rekan');
    $this->get('/kontak')->assertSee('application/rss+xml', false);
});

test('an old featured article gives way to the newest one', function () {
    $old = Insight::query()->create(['title' => 'Unggulan Lama', 'slug' => 'unggulan-lama', 'content' => 'x', 'status' => 'published', 'featured' => true, 'published_at' => now()->subDays(40)]);
    $new = Insight::query()->create(['title' => 'Tulisan Baru', 'slug' => 'tulisan-baru', 'content' => 'x', 'status' => 'published', 'published_at' => now()->subDay()]);

    $this->get(route('insights.index'))->assertOk()->assertSee('data-featured-editorial="'.$new->id.'"', false);

    $old->update(['published_at' => now()->subDays(10)]);
    $this->get(route('insights.index'))->assertSee('data-featured-editorial="'.$old->id.'"', false);
});
