<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/** Merapikan teks saat ditampilkan; naskah yang tersimpan tidak diubah. */
class Typography
{
    /** Untuk judul dan ringkasan: tanda kutip lengkung, nomor putusan dan pasal tidak terpotong di akhir baris. */
    public static function text(?string $text): HtmlString
    {
        $text = Str::squish((string) $text);
        $text = preg_replace(['/(^|[\s(\[\/—–])"/u', '/(^|[\s(\[\/—–])\'/u'], ['$1“', '$1‘'], $text) ?? $text;
        $text = str_replace(['"', "'"], ['”', '’'], $text);

        return new HtmlString(self::bind(e($text)));
    }

    /** Untuk naskah HTML: hanya teks di luar tag yang disentuh. */
    public static function html(?string $html): string
    {
        $parts = preg_split('/(<[^>]*>)/', (string) $html, -1, PREG_SPLIT_DELIM_CAPTURE);

        if ($parts === false) {
            return (string) $html;
        }

        foreach ($parts as $index => $part) {
            if ($index % 2 === 0 && $part !== '') {
                $parts[$index] = self::bind($part);
            }
        }

        return implode('', $parts);
    }

    private static function bind(string $text): string
    {
        $bound = preg_replace(
            [
                '/\b(Pasal|Ayat|Nomor|No\.|Tahun|Huruf|Angka)[ \n](?=\(?\d)/iu',
                '~(?<![\w/])\d+(?:-\d+)*/[A-Z][A-Z.]*(?:[-/.][A-Z0-9.]+)*/\d{4}(?![\w/])~u',
            ],
            ["$1\u{00A0}", '<span class="nobr">$0</span>'],
            $text,
        );

        return $bound ?? $text;
    }
}
