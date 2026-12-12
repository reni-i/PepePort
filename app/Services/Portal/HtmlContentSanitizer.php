<?php

namespace App\Services\Portal;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Sanitasi konten HTML dari editor rich text agar aman dari XSS sebelum
 * disimpan ke database dan ditampilkan pada halaman publik.
 */
class HtmlContentSanitizer
{
    /**
     * @var list<string>
     */
    private const ALLOWED_TAGS = [
        'p',
        'br',
        'strong',
        'b',
        'em',
        'i',
        'u',
        's',
        'h2',
        'h3',
        'h4',
        'ul',
        'ol',
        'li',
        'blockquote',
        'a',
        'hr',
    ];

    /**
     * @var list<string>
     */
    private const DROP_ENTIRELY_TAGS = [
        'script',
        'style',
        'iframe',
        'object',
        'embed',
        'form',
        'input',
        'textarea',
        'select',
        'button',
        'svg',
        'math',
        'noscript',
        'template',
    ];

    public function sanitize(?string $html): string
    {
        if (! is_string($html)) {
            return '';
        }

        $trimmed = trim($html);

        if ($trimmed === '') {
            return '';
        }

        $previousState = libxml_use_internal_errors(true);

        $document = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>'.$trimmed.'</body></html>';
        $document->loadHTML(
            mb_encode_numericentity($wrapped, [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8'),
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD,
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previousState);

        $body = $document->getElementsByTagName('body')->item(0);

        if (! $body instanceof DOMElement) {
            return '';
        }

        $this->sanitizeChildren($body);

        $output = '';

        foreach ($body->childNodes as $child) {
            $output .= $document->saveHTML($child);
        }

        return trim($output);
    }

    public function plainTextLength(string $sanitizedHtml): int
    {
        $plain = html_entity_decode(strip_tags($sanitizedHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalized = trim((string) preg_replace('/\s+/u', ' ', $plain));

        return mb_strlen($normalized);
    }

    private function sanitizeChildren(DOMNode $parent): void
    {
        $children = iterator_to_array($parent->childNodes);

        foreach ($children as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP_ENTIRELY_TAGS, true)) {
                $parent->removeChild($child);

                continue;
            }

            $this->sanitizeChildren($child);

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                while ($child->firstChild !== null) {
                    $parent->insertBefore($child->firstChild, $child);
                }

                $parent->removeChild($child);

                continue;
            }

            $this->sanitizeAttributes($child, $tag);
        }
    }

    private function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $allowedHref = null;

        if ($tag === 'a' && $element->hasAttribute('href')) {
            $rawHref = trim($element->getAttribute('href'));
            $allowedHref = $this->sanitizeHref($rawHref);
        }

        $attributeNames = [];

        foreach ($element->attributes as $attribute) {
            $attributeNames[] = $attribute->name;
        }

        foreach ($attributeNames as $attributeName) {
            $element->removeAttribute($attributeName);
        }

        if ($tag === 'a') {
            if ($allowedHref !== null) {
                $element->setAttribute('href', $allowedHref);
                $element->setAttribute('rel', 'noopener noreferrer');
                if (str_starts_with($allowedHref, 'http://') || str_starts_with($allowedHref, 'https://')) {
                    $element->setAttribute('target', '_blank');
                }
            }
        }
    }

    private function sanitizeHref(string $href): ?string
    {
        $decoded = trim(html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if ($decoded === '') {
            return null;
        }

        // Tolak kontrol karakter atau whitespace tersembunyi sebelum scheme.
        $controlStripped = preg_replace('/[\x00-\x20\x7F]+/u', '', $decoded) ?? '';

        if ($controlStripped === '') {
            return null;
        }

        if (str_starts_with($controlStripped, '/') && ! str_starts_with($controlStripped, '//')) {
            return $decoded;
        }

        $scheme = strtolower((string) parse_url($controlStripped, PHP_URL_SCHEME));

        if (! in_array($scheme, ['http', 'https', 'mailto'], true)) {
            return null;
        }

        return $decoded;
    }
}
