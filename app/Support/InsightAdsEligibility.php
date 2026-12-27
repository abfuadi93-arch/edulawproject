<?php

namespace App\Support;

use App\Enums\InsightStatus;
use App\Models\Insight;
use Illuminate\Http\Request;

final class InsightAdsEligibility
{
    public static function allows(Insight $insight, Request $request): bool
    {
        // Match the layout's indexable tracking/presentation variants; real
        // filters, preview flags and pagination never opt an article into ads.
        $contentParameters = array_filter($request->query(), fn ($value, $key) => ! in_array($key, ['view', 'source', 'gclid', 'fbclid'], true)
            && ! str_starts_with($key, 'utm_'), ARRAY_FILTER_USE_BOTH);

        return $insight->status === InsightStatus::Published
            && $insight->published_at !== null
            && $insight->published_at->lte(now())
            && PublicContentQuality::insight($insight)
            && $contentParameters === []
            && self::bodyWordCount((string) $insight->content) >= (int) config('adsense.minimum_article_words', 500);
    }

    public static function bodyWordCount(string $html): int
    {
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="article-word-count">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $root = $doc->getElementById('article-word-count');

        if (! $root) {
            return 0;
        }

        $nodes = (new \DOMXPath($doc))->query('.//script | .//style | .//nav | .//footer | .//aside | .//sup[@data-footnote-id] | .//*[@role="doc-endnotes" or @role="doc-footnote" or @id="footnotes" or @id="insight-footnotes-heading" or contains(concat(" ", normalize-space(@class), " "), " insight-footnotes ")]', $root);
        foreach (iterator_to_array($nodes) as $node) {
            $node->parentNode?->removeChild($node);
        }

        // Block boundaries separate words, even without whitespace in the HTML.
        $text = preg_replace('~</?(?:p|div|li|h[1-6]|br|section|article|tr|td|th|blockquote)\b[^>]*>~i', ' ', $doc->saveHTML($root));

        return PublicContentQuality::wordCount($text);
    }
}
