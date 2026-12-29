<?php

namespace App\Support;

use Illuminate\Support\Str;

class ArticleContent
{
    private const READ_ALSO_MIN_WORDS = 300;

    /**
     * Prepare rich-editor HTML for public article rendering without mutating
     * the stored content.
     *
     * @return array{html: string, headings: array<int, array{level: int, id: string, title: string}>}
     */
    public static function prepare(?string $html): array
    {
        if (blank($html)) {
            return [
                'html' => '',
                'headings' => [],
            ];
        }

        $html = SafeHtml::clean($html);
        $headings = [];
        $usedIds = [];
        $fallbackPosition = 0;
        $levelsToRaise = self::levelsToRaise($html);

        $preparedHtml = preg_replace_callback(
            '/<h([1-4])([^>]*)>(.*?)<\/h\1\s*>/is',
            function (array $matches) use (&$headings, &$usedIds, &$fallbackPosition, $levelsToRaise): string {
                $originalLevel = (int) $matches[1];
                $level = max(2, $originalLevel - $levelsToRaise);
                $attributes = $matches[2];
                $innerHtml = $matches[3];
                $title = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($innerHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');

                preg_match('/\sid\s*=\s*(["\'])(.*?)\1/i', $attributes, $idMatch);
                $attributes = preg_replace('/\s+id\s*=\s*(["\']).*?\1/i', '', $attributes) ?? $attributes;

                $fallbackPosition++;
                $baseId = Str::slug($idMatch[2] ?? $title);
                $baseId = $baseId !== '' ? $baseId : "bagian-{$fallbackPosition}";
                $id = $baseId;
                $suffix = 2;

                while (isset($usedIds[$id])) {
                    $id = "{$baseId}-{$suffix}";
                    $suffix++;
                }

                $usedIds[$id] = true;

                if ($title !== '' && $level <= 3) {
                    $headings[] = [
                        'level' => $level,
                        'id' => $id,
                        'title' => $title,
                    ];
                }

                return sprintf(
                    '<h%d%s id="%s">%s</h%d>',
                    $level,
                    $attributes,
                    e($id),
                    $innerHtml,
                    $level,
                );
            },
            $html,
        );

        return [
            'html' => $preparedHtml ?? $html,
            'headings' => $headings,
        ];
    }

    /** Selisih tingkat subjudul tertinggi dengan h2, agar bagian utama selalu tampil sebagai h2. */
    private static function levelsToRaise(string $html): int
    {
        preg_match_all('/<h([1-4])\b/i', $html, $matches);

        return $matches[1] === [] ? 0 : max(0, (int) min($matches[1]) - 2);
    }

    /**
     * Belah isi tulisan di dekat pertengahan, hanya di sela blok paling luar, agar
     * tautan "Baca juga" tidak masuk ke daftar, kutipan, atau tabel.
     *
     * @return array{0: string, 1: string}|null
     */
    public static function splitForReadAlso(string $html): ?array
    {
        $total = str_word_count(strip_tags($html));

        if ($total < self::READ_ALSO_MIN_WORDS) {
            return null;
        }

        preg_match_all('~<(/?)([a-z][a-z0-9]*)\b[^>]*?(/?)>~i', $html, $tags, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        $void = ['area', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr'];
        $depth = 0;
        $best = null;

        foreach ($tags as $tag) {
            $name = strtolower($tag[2][0]);

            if (in_array($name, $void, true) || $tag[3][0] === '/') {
                continue;
            }

            $depth += $tag[1][0] === '/' ? -1 : 1;

            if ($depth < 0) {
                return null;
            }

            if ($depth > 0 || $name !== 'p') {
                continue;
            }

            $offset = $tag[0][1] + strlen($tag[0][0]);
            $position = str_word_count(strip_tags(substr($html, 0, $offset))) / $total;

            if ($position < .3 || $position > .7) {
                continue;
            }

            if (! self::isNaturalBreak(substr($html, 0, $offset), substr($html, $offset))) {
                continue;
            }

            // Jeda sebelum subjudul lebih wajar daripada di tengah pembahasan.
            $score = abs($position - .5) + (preg_match('~^\s*<h[2-3]\b~i', substr($html, $offset)) ? 0 : 1);

            if ($best === null || $score < $best[0]) {
                $best = [$score, $offset];
            }
        }

        return $best === null || $depth !== 0 ? null : [substr($html, 0, $best[1]), substr($html, $best[1])];
    }

    /** Jangan memisahkan "yaitu:" dari daftarnya, atau subjudul tebal dari paragrafnya. */
    private static function isNaturalBreak(string $before, string $after): bool
    {
        if (! preg_match('~^\s*<(p|h[2-4])\b~i', $after)) {
            return false;
        }

        $paragraph = substr($before, (int) strripos($before, '<p'));
        $text = trim(html_entity_decode(strip_tags($paragraph), ENT_QUOTES | ENT_HTML5, 'UTF-8'), " \t\n\r\0\x0B\u{A0}");

        return mb_strlen($text) >= 60 && ! preg_match('~[:;,]\s*(\[?\d+\]?)?$~u', $text);
    }
}
