<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerAction;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Menyaring naskah HTML di server sebelum ditampilkan.
 *
 * Penyaringan editor hanya berlaku di peramban, sehingga dapat dilewati oleh akun yang dibajak.
 */
final class SafeHtml
{
    private const DROPPED = [
        'script', 'style', 'iframe', 'object', 'embed', 'applet', 'form', 'input', 'button', 'textarea', 'select', 'option',
        'template', 'noscript', 'svg', 'math', 'link', 'meta', 'base', 'title', 'head',
    ];

    private const ATTRIBUTES = [
        'class', 'id', 'dir', 'lang', 'title', 'align', 'style', 'hidden', 'aria-label', 'aria-hidden',
        'data-footnote-id', 'data-footnote-number', 'data-footnote-content', 'data-footnote-persisted',
        'data-footnote-deleted-id', 'data-footnote-orphan-id',
    ];

    private static ?HtmlSanitizer $sanitizer = null;

    public static function clean(?string $html): string
    {
        if (blank($html)) {
            return '';
        }

        // Teks biasa tidak perlu diurai.
        return str_contains((string) $html, '<') ? self::sanitizer()->sanitize((string) $html) : (string) $html;
    }

    private static function sanitizer(): HtmlSanitizer
    {
        if (self::$sanitizer) {
            return self::$sanitizer;
        }

        // Unsur yang tidak dikenal dibuka bungkusnya, bukan dibuang bersama teksnya.
        $config = (new HtmlSanitizerConfig)
            ->defaultAction(HtmlSanitizerAction::Block)
            ->allowSafeElements()
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowRelativeLinks()
            ->allowMediaSchemes(['http', 'https'])
            ->allowRelativeMedias()
            ->withAttributeSanitizer(new SafeStyleAttribute)
            ->withMaxInputLength(-1);

        foreach (self::ATTRIBUTES as $attribute) {
            $config = $config->allowAttribute($attribute, '*');
        }

        foreach (self::DROPPED as $element) {
            $config = $config->dropElement($element);
        }

        return self::$sanitizer = new HtmlSanitizer($config);
    }
}
