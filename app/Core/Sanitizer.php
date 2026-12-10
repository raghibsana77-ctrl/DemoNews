<?php

declare(strict_types=1);

namespace App\Core;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * Allow-list HTML sanitizer for editor content.
 *
 * Uses DOMDocument (not regexes), removes active content, and validates URLs.
 * The editor is trusted, but sanitising on write means a compromised session or
 * pasted malicious markup still cannot inject scripts into public pages.
 */
final class Sanitizer
{
    private const ALLOWED = [
        'p', 'br', 'hr', 'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup',
        'blockquote', 'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'a', 'img',
        'figure', 'figcaption', 'table', 'thead', 'tbody', 'tr', 'th', 'td',
        'iframe', 'div', 'span',
    ];

    private const GLOBAL_ATTRS = ['class'];

    private const TAG_ATTRS = [
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'width', 'height', 'loading', 'decoding'],
        'iframe' => ['src', 'title', 'width', 'height', 'allowfullscreen', 'loading'],
        'td' => ['colspan', 'rowspan'],
        'th' => ['colspan', 'rowspan', 'scope'],
    ];

    private const SAFE_CLASSES = [
        'bp-embed', 'bp-video', 'bp-caption', 'bp-note', 'bp-quote',
    ];

    public static function clean(string $html, int $maxBytes = 500000): string
    {
        if (strlen($html) > $maxBytes) {
            $html = substr($html, 0, $maxBytes);
        }
        if (trim($html) === '') {
            return '';
        }

        $previous = libxml_use_internal_errors(true);
        $doc = new DOMDocument('1.0', 'UTF-8');
        $loaded = $doc->loadHTML(
            '<?xml encoding="utf-8" ?><div id="bp-root">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$loaded) {
            return '';
        }

        $root = $doc->getElementById('bp-root');
        if (!$root) {
            return '';
        }

        self::walk($root, true);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }
        return trim($out);
    }

    public static function plain(string $html): string
    {
        return trim(preg_replace('/\s+/', ' ', strip_tags($html)) ?? '');
    }

    private static function walk(DOMNode $node, bool $isRoot = false): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof DOMText) {
                continue;
            }
            if (!$child instanceof DOMElement) {
                $node->removeChild($child);
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, ['script', 'style', 'noscript', 'template', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'link', 'meta', 'svg', 'math'], true)) {
                $node->removeChild($child);
                continue;
            }

            if (!in_array($tag, self::ALLOWED, true)) {
                // Unwrap unknown tags but keep their (sanitised) text content.
                self::walk($child);
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            self::cleanAttributes($child, $tag);
            self::walk($child);
        }
    }

    private static function cleanAttributes(DOMElement $el, string $tag): void
    {
        $allowed = array_merge(self::GLOBAL_ATTRS, self::TAG_ATTRS[$tag] ?? []);
        $remove = [];
        foreach ($el->attributes as $attr) {
            $name = strtolower($attr->nodeName);
            if (!in_array($name, $allowed, true)) {
                $remove[] = $name;
            }
        }
        foreach ($remove as $name) {
            $el->removeAttribute($name);
        }

        if ($tag === 'a') {
            $href = trim($el->getAttribute('href'));
            if ($href === '' || !self::safeUrl($href, false)) {
                $el->removeAttribute('href');
                $el->removeAttribute('target');
            } else {
                $el->setAttribute('rel', 'noopener noreferrer');
                if ($el->getAttribute('target') === '_blank' || self::isExternal($href)) {
                    $el->setAttribute('target', '_blank');
                } else {
                    $el->removeAttribute('target');
                }
            }
        }

        if ($tag === 'img') {
            $src = trim($el->getAttribute('src'));
            if ($src === '' || !self::safeUrl($src, true)) {
                $el->parentNode?->removeChild($el);
                return;
            }
            $el->setAttribute('loading', 'lazy');
            $el->setAttribute('decoding', 'async');
            $width = $el->getAttribute('width');
            $height = $el->getAttribute('height');
            if ($width !== '' && (!ctype_digit($width) || (int) $width > 10000)) {
                $el->removeAttribute('width');
            }
            if ($height !== '' && (!ctype_digit($height) || (int) $height > 10000)) {
                $el->removeAttribute('height');
            }
        }

        if ($tag === 'iframe') {
            $src = trim($el->getAttribute('src'));
            if (!self::safeEmbed($src)) {
                $el->parentNode?->removeChild($el);
                return;
            }
            $el->setAttribute('loading', 'lazy');
            $el->setAttribute('title', $el->getAttribute('title') ?: 'Embedded video');
            $el->setAttribute('allowfullscreen', 'allowfullscreen');
            $width = $el->getAttribute('width');
            $height = $el->getAttribute('height');
            if ($width !== '' && (!ctype_digit($width) || (int) $width > 1600)) {
                $el->removeAttribute('width');
            }
            if ($height !== '' && (!ctype_digit($height) || (int) $height > 1600)) {
                $el->removeAttribute('height');
            }
        }

        if ($tag === 'div' || $tag === 'span') {
            $classes = preg_split('/\s+/', trim($el->getAttribute('class'))) ?: [];
            $safe = array_values(array_intersect($classes, self::SAFE_CLASSES));
            if ($safe === []) {
                $el->removeAttribute('class');
            } else {
                $el->setAttribute('class', implode(' ', $safe));
            }
        }

        if ($tag === 'th') {
            $scope = strtolower($el->getAttribute('scope'));
            if (!in_array($scope, ['row', 'col'], true)) {
                $el->removeAttribute('scope');
            }
        }
    }

    private static function safeUrl(string $url, bool $image): bool
    {
        $url = trim($url);
        if ($url === '' || str_contains($url, "\0")) {
            return false;
        }
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return true;
        }
        if (preg_match('#^https?://#i', $url)) {
            return true;
        }
        if ($image && preg_match('#^data:image/(png|jpeg|webp|gif);base64,[A-Za-z0-9+/=]+$#i', $url)) {
            return true;
        }
        if (!$image && preg_match('#^(mailto:|tel:)#i', $url)) {
            return true;
        }
        return false;
    }

    private static function isExternal(string $url): bool
    {
        if (!preg_match('#^https?://#i', $url)) {
            return false;
        }
        $host = parse_url($url, PHP_URL_HOST);
        $local = parse_url(Config::get('APP_URL'), PHP_URL_HOST);
        return $host && $local && strcasecmp($host, $local) !== 0;
    }

    private static function safeEmbed(string $src): bool
    {
        if (!preg_match('#^https://#i', $src)) {
            return false;
        }
        $host = strtolower((string) parse_url($src, PHP_URL_HOST));
        $path = (string) parse_url($src, PHP_URL_PATH);
        if (in_array($host, ['www.youtube.com', 'youtube.com'], true)) {
            return str_starts_with($path, '/embed/');
        }
        if ($host === 'player.vimeo.com') {
            return str_starts_with($path, '/video/');
        }
        return $host === 'www.youtube-nocookie.com' && str_starts_with($path, '/embed/');
    }
}
