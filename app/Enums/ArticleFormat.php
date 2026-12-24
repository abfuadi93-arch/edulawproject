<?php

namespace App\Enums;

enum ArticleFormat: string
{
    case Brief = 'ringkas';
    case Analysis = 'analisis';

    /** Patokan Ringkas 500–600 kata, dengan sedikit kelonggaran. */
    private const BRIEF_MAX_WORDS = 700;

    public function label(): string
    {
        return match ($this) {
            self::Brief => 'Ringkas',
            self::Analysis => 'Analisis',
        };
    }

    public static function options(): array
    {
        return array_column(array_map(fn (self $format): array => [$format->value, $format->label()], self::cases()), 1, 0);
    }

    public static function suggestFor(int $words): ?self
    {
        return match (true) {
            $words === 0 => null,
            $words <= self::BRIEF_MAX_WORDS => self::Brief,
            default => self::Analysis,
        };
    }

    /** Jumlah kata isi artikel tanpa penanda catatan kaki. */
    public static function wordCount(?string $html): int
    {
        $body = preg_replace('/<sup\b[^>]*data-footnote-id[^>]*>.*?<\/sup>/is', '', (string) $html) ?? '';
        $text = html_entity_decode(strip_tags(preg_replace('/<[^>]+>/', ' $0', $body) ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return (int) preg_match_all('/[\p{L}\p{N}]+(?:[-\'’.][\p{L}\p{N}]+)*/u', $text);
    }
}
