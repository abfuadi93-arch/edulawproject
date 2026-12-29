<?php

use App\Models\Insight;
use App\Support\ArticleContent;

$paragraph = '<p>'.trim(str_repeat('kata hukum ', 40)).'</p>';

function readingInsight(string $slug, string $content, int $minutesAgo = 1): Insight
{
    return Insight::query()->create([
        'title' => 'Tulisan & Uji '.$slug,
        'slug' => $slug,
        'content' => $content,
        'status' => 'published',
        'published_at' => now()->subMinutes($minutesAgo),
    ]);
}

it('splits long articles before a subheading near the middle without losing content', function () use ($paragraph) {
    $html = $paragraph.$paragraph.'<h2>Bagian</h2>'.$paragraph.$paragraph.$paragraph;
    $parts = ArticleContent::splitForReadAlso($html);

    expect($parts)->toBeArray()
        ->and($parts[0].$parts[1])->toBe($html)
        ->and($parts[1])->toStartWith('<h2>Bagian</h2>');
});

it('never splits inside lists, quotes, or tables, and skips short or broken content', function () use ($paragraph) {
    expect(ArticleContent::splitForReadAlso($paragraph))->toBeNull()
        ->and(ArticleContent::splitForReadAlso('<blockquote>'.str_repeat($paragraph, 6).'</blockquote>'))->toBeNull()
        ->and(ArticleContent::splitForReadAlso('</div>'.str_repeat($paragraph, 6)))->toBeNull()
        ->and(ArticleContent::splitForReadAlso('<div>'.str_repeat($paragraph, 6)))->toBeNull();

    $mixed = $paragraph.$paragraph.'<ul><li>'.$paragraph.'</li></ul>'.$paragraph.$paragraph.'<p>Baris<br>baru <img src="a.jpg"></p>';
    [$before] = ArticleContent::splitForReadAlso($mixed);
    expect(substr_count($before, '<ul>'))->toBe(substr_count($before, '</ul>'));
});

it('shows one read-also link that is not repeated among related articles', function () use ($paragraph) {
    $main = readingInsight('utama', str_repeat($paragraph, 6));
    foreach (range(1, 4) as $i) {
        readingInsight('terkait-'.$i, '<p>Isi.</p>', $i + 1);
    }

    $html = $this->get(route('insights.show', $main->slug))->assertOk()
        ->assertSee('data-reading-progress', false)
        ->assertSee('data-copy-link="'.route('insights.show', $main->slug).'"', false)
        ->assertSee('https://wa.me/?text='.rawurlencode($main->title.' '.route('insights.show', $main->slug)), false)
        ->getContent();
    $xpath = new DOMXPath(tap(new DOMDocument, fn ($document) => @$document->loadHTML($html)));
    $also = $xpath->query('//aside[@data-read-also]//a');
    $related = collect($xpath->query('//section[@aria-labelledby="related-editorials-heading"]//article//h3/a'))->map(fn ($link) => $link->getAttribute('href'));

    expect($also->length)->toBe(1)
        ->and($related)->toHaveCount(3)
        ->and($related)->not->toContain($also->item(0)->getAttribute('href'));

    $this->get(route('insights.show', 'terkait-1'))->assertOk()->assertDontSee('data-read-also', false);
});

it('keeps an introduction with its list and a bold subheading with its paragraph', function () use ($paragraph) {
    $intro = '<p>Undang-undang menentukan bahwa hak tersebut hanya dapat dibatasi dengan syarat, yaitu:<sup>[6]</sup></p>';
    $html = $paragraph.$paragraph.$intro.'<ol><li>Syarat pertama</li></ol>'.'<p><strong>Subjudul Tebal</strong></p>'.$paragraph.$paragraph;
    $parts = ArticleContent::splitForReadAlso($html);

    expect($parts[0].$parts[1])->toBe($html)
        ->and($parts[0])->not->toEndWith($intro)
        ->and($parts[0])->not->toEndWith('</strong></p>');
});

it('places reading tools after the title and the writer before the article facts', function () use ($paragraph) {
    $article = readingInsight('alat-baca', $paragraph);
    $article->authors()->create(['name' => 'Penulis Uji', 'slug' => 'penulis-uji', 'is_active' => true]);

    $this->get(route('insights.show', $article->slug))->assertOk()
        ->assertSeeInOrder(['</h1>', 'data-article-tools', 'data-article-byline', 'id="article-citation-heading"', 'article-side', 'class="article-writers"', 'id="article-about-heading"'], false)
        ->assertSee('https://www.google.com/preferences/favorites?q='.parse_url(route('home'), PHP_URL_HOST), false);
});
