<?php
declare(strict_types=1);

namespace Radiant\Security;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Sanitizare pe listă albă pentru conținutul editabil din administrare.
 * Tot ce nu e explicit permis este eliminat; conținutul elementelor periculoase dispare complet.
 */
final class Sanitizer
{
    private const ALLOWED = [
        'p' => [], 'br' => [], 'strong' => [], 'em' => [], 'h2' => ['id'], 'h3' => ['id'], 'h4' => [],
        'ul' => [], 'ol' => [], 'li' => [], 'a' => ['href', 'title'], 'blockquote' => [], 'hr' => [],
        'figure' => [], 'figcaption' => [], 'img' => ['src', 'alt', 'width', 'height'],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => ['scope'], 'td' => ['colspan', 'rowspan'],
        'small' => [], 'mark' => [],
    ];
    private const RENAME = ['b' => 'strong', 'i' => 'em', 'h1' => 'h2', 'div' => 'p'];
    private const DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'noscript', 'template',
        'svg', 'math', 'form', 'input', 'button', 'textarea', 'select', 'link', 'meta', 'base', 'frame', 'frameset', 'title', 'head'];

    public static function html(string $html): string
    {
        $html = ro_norm(trim($html));
        if ($html === '') {
            return '';
        }
        $doc = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"?><!DOCTYPE html><html><body><div id="__root">' . $html . '</div></body></html>',
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $root = $doc->getElementById('__root');
        if (!$root) {
            return '';
        }
        self::clean($root, $doc);
        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }
        // Elimină paragrafele goale lăsate de editor.
        $out = preg_replace('~<p>(\s|&nbsp;|<br>)*</p>~u', '', $out) ?? '';
        return trim($out);
    }

    private static function clean(DOMNode $node, DOMDocument $doc): void
    {
        $children = [];
        foreach ($node->childNodes as $c) {
            $children[] = $c;
        }
        foreach ($children as $child) {
            if ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE || $child->nodeType === XML_CDATA_SECTION_NODE) {
                $node->removeChild($child);
                continue;
            }
            if (!$child instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);
            if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                $node->removeChild($child);
                continue;
            }
            if (isset(self::RENAME[$tag])) {
                $new = $doc->createElement(self::RENAME[$tag]);
                while ($child->firstChild) {
                    $new->appendChild($child->firstChild);
                }
                $node->replaceChild($new, $child);
                $child = $new;
                $tag = self::RENAME[$tag];
            }
            if (!isset(self::ALLOWED[$tag])) {
                // Păstrează textul, elimină eticheta.
                self::clean($child, $doc);
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }
            $allowedAttrs = self::ALLOWED[$tag];
            $attrs = [];
            foreach ($child->attributes as $a) {
                $attrs[] = $a->name;
            }
            foreach ($attrs as $name) {
                $lname = strtolower($name);
                $value = $child->getAttribute($name);
                if (!in_array($lname, $allowedAttrs, true)) {
                    $child->removeAttribute($name);
                    continue;
                }
                if ($lname === 'href') {
                    $safe = self::safeUrl($value, true);
                    $safe === null ? $child->removeAttribute($name) : $child->setAttribute('href', $safe);
                } elseif ($lname === 'src') {
                    $safe = self::safeUrl($value, false);
                    $safe === null ? $node->removeChild($child) : $child->setAttribute('src', $safe);
                    if ($safe === null) {
                        continue 2;
                    }
                } elseif (in_array($lname, ['width', 'height', 'colspan', 'rowspan'], true)) {
                    if (!ctype_digit($value) || (int) $value > 4000) {
                        $child->removeAttribute($name);
                    }
                } elseif ($lname === 'id') {
                    if (!preg_match('~^[a-z][a-z0-9-]{0,60}$~', $value)) {
                        $child->removeAttribute($name);
                    }
                } elseif ($lname === 'scope') {
                    if (!in_array($value, ['col', 'row'], true)) {
                        $child->removeAttribute($name);
                    }
                }
            }
            if ($tag === 'a' && $child->hasAttribute('href') && preg_match('~^https?://~i', $child->getAttribute('href'))) {
                $child->setAttribute('rel', 'noopener');
            }
            if ($tag === 'img') {
                $child->setAttribute('loading', 'lazy');
                $child->setAttribute('decoding', 'async');
                if (!$child->hasAttribute('alt')) {
                    $child->setAttribute('alt', '');
                }
            }
            self::clean($child, $doc);
        }
    }

    /** Permite doar http(s), mailto, tel, ancore și căi relative. Imaginile doar locale sau https. */
    public static function safeUrl(string $url, bool $isLink): ?string
    {
        $url = trim(preg_replace('~[\x00-\x20\x7F]+~', '', $url) ?? '');
        if ($url === '') {
            return null;
        }
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return $url;
        }
        if ($isLink && str_starts_with($url, '#')) {
            return $url;
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $ok = $isLink ? ['http', 'https', 'mailto', 'tel'] : ['https'];
        return in_array($scheme, $ok, true) ? $url : null;
    }

    /** Text simplu dintr-un fragment HTML (pentru meta descrieri, e-mail text). */
    public static function toText(string $html): string
    {
        $html = preg_replace('~<(br|/p|/li|/h[1-6]|/blockquote|/tr)\b[^>]*>~i', "\n", $html) ?? '';
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace("~\n{3,}~", "\n\n", preg_replace('~[ \t]+~', ' ', $text) ?? '') ?? '');
    }
}
