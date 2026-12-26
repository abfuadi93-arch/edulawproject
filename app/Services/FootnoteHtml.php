<?php

namespace App\Services;

use DOMElement;
use DOMNode;

final class FootnoteHtml
{
    public static function clean(string $html, bool $autolink = false): string
    {
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="footnote-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $root = $doc->getElementById('footnote-root');
        $render = function (DOMNode $node, bool $insideLink = false) use (&$render, $autolink): string {
            if ($node instanceof \DOMText) {
                $text = $node->textContent;
                if (! $autolink || $insideLink) {
                    return e($text);
                }

                $parts = preg_split('~(https?://[^\s<>"]+)~iu', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
                $result = '';
                foreach ($parts as $index => $part) {
                    if ($index % 2 === 0) {
                        $result .= e($part);
                    } else {
                        $url = rtrim($part, '.,;:');
                        while (str_ends_with($url, ')') && substr_count($url, ')') > substr_count($url, '(')) {
                            $url = substr($url, 0, -1);
                        }
                        $result .= '<a href="'.e($url).'" rel="noopener noreferrer">'.e($url).'</a>'.e(substr($part, strlen($url)));
                    }
                }

                return $result;
            }
            if (! $node instanceof DOMElement) {
                return '';
            }
            $tag = strtolower($node->tagName);
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed'], true)) {
                return '';
            }
            $children = '';
            foreach ($node->childNodes as $child) {
                $children .= $render($child, $insideLink || $tag === 'a');
            }
            if (in_array($tag, ['i', 'em'], true)) {
                return '<em>'.$children.'</em>';
            }
            if ($tag === 'a') {
                $url = trim($node->getAttribute('href'));
                if (filter_var($url, FILTER_VALIDATE_URL) && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)) {
                    return '<a href="'.e($url).'" rel="noopener noreferrer">'.$children.'</a>';
                }
            }

            return $children.(in_array($tag, ['p', 'div', 'br', 'li'], true) ? ' ' : '');
        };
        $result = '';
        if ($root) {
            foreach ($root->childNodes as $node) {
                $result .= $render($node);
            }
        }

        return trim($result);
    }
}
