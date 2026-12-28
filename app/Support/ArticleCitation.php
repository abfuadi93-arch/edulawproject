<?php

namespace App\Support;

use App\Models\Insight;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Sitasi bentuk catatan kaki Chicago, tanpa membalik nama penulis Indonesia. */
final class ArticleCitation
{
    /** @param Collection<int, string> $authors */
    public static function make(Insight $insight, Collection $authors): string
    {
        return collect([
            self::authors($authors),
            '“'.self::title($insight->title).',”',
            'Edulaw Project,',
            $insight->published_at ? $insight->published_at->copy()->locale('id')->translatedFormat('j F Y').',' : null,
            route('insights.show', $insight->slug).'.',
        ])->filter()->implode(' ');
    }

    private static function authors(Collection $authors): ?string
    {
        $names = $authors->map(fn (string $name): string => Str::squish($name))->filter()->values();

        return match (true) {
            $names->isEmpty() => null,
            $names->count() > 2 => $names->first().' dkk.,',
            default => $names->implode(' dan ').',',
        };
    }

    private static function title(string $title): string
    {
        $title = Str::squish(html_entity_decode(strip_tags($title), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return rtrim((string) preg_replace(['/["“”]([^"“”]+)["“”]/u'], ['‘$1’'], $title), '.,');
    }
}
