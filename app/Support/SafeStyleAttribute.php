<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/** Hanya gaya penataan naskah; gaya yang dapat menutupi halaman atau memuat berkas luar dibuang. */
final class SafeStyleAttribute implements AttributeSanitizerInterface
{
    private const PROPERTIES = [
        'text-align', 'vertical-align', 'list-style-type', 'text-decoration', 'font-style', 'font-weight',
        'width', 'height', 'max-width', 'float', 'padding-left', 'margin-left', 'margin-right', 'border-collapse',
    ];

    public function getSupportedElements(): ?array
    {
        return null;
    }

    public function getSupportedAttributes(): ?array
    {
        return ['style'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        $kept = [];

        foreach (explode(';', $value) as $declaration) {
            [$property, $setting] = array_pad(array_map(trim(...), explode(':', $declaration, 2)), 2, '');
            $property = strtolower($property);

            if (in_array($property, self::PROPERTIES, true) && preg_match('/^[a-z0-9 .%-]{1,40}$/i', $setting)) {
                $kept[] = $property.': '.$setting;
            }
        }

        return $kept === [] ? null : implode('; ', $kept);
    }
}
