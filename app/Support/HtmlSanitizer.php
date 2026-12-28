<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;

class HtmlSanitizer
{
    /**
     * Tags that execute scripts or break outer document structure and must never
     * be persisted or executed inside HTML document templates or generated letters.
     *
     * @var list<string>
     */
    private const BLOCKED_TAGS = [
        'script',
        'iframe',
        'object',
        'embed',
        'applet',
        'base',
        'meta',
        'link',
        'form',
    ];

    /**
     * Remove active script vectors (`<script>`, `on*` event attributes,
     * `javascript:` / `vbscript:` / `data:text/html` URIs) while preserving
     * A4 print layout markup, inline CSS styles, tables, and safe images.
     */
    public static function cleanLetterHtml(?string $html): string
    {
        if (! is_string($html) || trim($html) === '') {
            return '';
        }

        // Preserve page-break HTML comments across DOM serialization cleanly
        $placeholderPrefix = '<!--__WK_PAGE_BREAK_TOKEN_';
        $placeholderSuffix = '__-->';
        $commentTokens = [];
        $prepped = preg_replace_callback(
            '/<!--\s*(?:MANUAL_)?PAGE_BREAK\s*-->/i',
            function (array $match) use (&$commentTokens, $placeholderPrefix, $placeholderSuffix): string {
                $idx = count($commentTokens);
                $commentTokens[$idx] = $match[0];

                return $placeholderPrefix.$idx.$placeholderSuffix;
            },
            $html,
        ) ?? $html;

        $previousLibxml = libxml_use_internal_errors(true);

        try {
            $dom = new DOMDocument('1.0', 'UTF-8');
            $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="__wk_sanitize_root">'.$prepped.'</div></body></html>';

            $loaded = $dom->loadHTML(
                mb_convert_encoding($wrapped, 'HTML-ENTITIES', 'UTF-8'),
                LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD,
            );

            if (! $loaded) {
                return static::regexFallbackStrip($html);
            }

            $xpath = new DOMXPath($dom);

            foreach (self::BLOCKED_TAGS as $tag) {
                $nodes = $xpath->query('//'.$tag);
                if ($nodes !== false) {
                    foreach (iterator_to_array($nodes) as $node) {
                        $node->parentNode?->removeChild($node);
                    }
                }
            }

            $allElements = $xpath->query('//*');
            if ($allElements !== false) {
                foreach (iterator_to_array($allElements) as $element) {
                    if (! $element instanceof DOMElement || ! $element->hasAttributes()) {
                        continue;
                    }

                    foreach (iterator_to_array($element->attributes) as $attr) {
                        $name = strtolower($attr->nodeName);
                        $value = (string) $attr->nodeValue;

                        if (str_starts_with($name, 'on') || $name === 'srcdoc') {
                            $element->removeAttribute($attr->nodeName);

                            continue;
                        }

                        if (in_array($name, ['href', 'src', 'xlink:href', 'action', 'formaction', 'poster'], true)) {
                            $normalized = preg_replace('/[\x00-\x20\x7f]+/', '', strtolower($value)) ?? '';
                            if (
                                str_starts_with($normalized, 'javascript:')
                                || str_starts_with($normalized, 'vbscript:')
                                || str_starts_with($normalized, 'data:text/html')
                                || str_starts_with($normalized, 'data:application/xhtml+xml')
                            ) {
                                $element->removeAttribute($attr->nodeName);
                            }
                        }

                        if ($name === 'style' && preg_match('/(?:expression\s*\(|javascript\s*:|@import\b)/i', $value)) {
                            $element->removeAttribute($attr->nodeName);
                        }
                    }
                }
            }

            $root = $dom->getElementById('__wk_sanitize_root');
            if (! $root instanceof DOMElement) {
                return static::regexFallbackStrip($html);
            }

            $output = '';
            foreach ($root->childNodes as $child) {
                $output .= $dom->saveHTML($child);
            }

            foreach ($commentTokens as $idx => $original) {
                $output = str_replace($placeholderPrefix.$idx.$placeholderSuffix, $original, $output);
            }

            return $output;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousLibxml);
        }
    }

    protected static function regexFallbackStrip(string $html): string
    {
        $cleaned = preg_replace('/<(script|iframe|object|embed|applet|base|meta|link|form)\b[^>]*>.*?<\/\1>/is', '', $html) ?? $html;
        $cleaned = preg_replace('/\son[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $cleaned) ?? $cleaned;

        return preg_replace('/\b(?:javascript|vbscript):/i', '', $cleaned) ?? $cleaned;
    }
}
