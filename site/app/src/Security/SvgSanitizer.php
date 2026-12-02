<?php
declare(strict_types=1);

namespace Radiant\Security;

use DOMDocument;
use DOMElement;

/**
 * Sanitizare strictă pentru logo SVG: doar forme, grupuri, gradienți și text.
 * Fără scripturi, evenimente, referințe externe, foreignObject sau entități.
 */
final class SvgSanitizer
{
    private const ELEMENTS = ['svg', 'g', 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon',
        'defs', 'lineargradient', 'radialgradient', 'stop', 'title', 'desc', 'text', 'tspan', 'clippath', 'mask', 'use', 'symbol'];
    private const ATTRS = ['viewbox', 'width', 'height', 'd', 'cx', 'cy', 'r', 'rx', 'ry', 'x', 'y', 'x1', 'x2', 'y1', 'y2',
        'points', 'fill', 'fill-rule', 'clip-rule', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin',
        'stroke-miterlimit', 'stroke-dasharray', 'opacity', 'fill-opacity', 'stroke-opacity', 'transform', 'id',
        'offset', 'stop-color', 'stop-opacity', 'gradientunits', 'gradienttransform', 'clip-path', 'mask',
        'font-family', 'font-size', 'font-weight', 'text-anchor', 'letter-spacing', 'xmlns', 'href', 'xlink:href',
        'preserveaspectratio', 'version', 'role', 'aria-label', 'fx', 'fy', 'spreadmethod', 'clippathunits', 'maskunits'];

    public static function clean(string $svg): ?string
    {
        if (strlen($svg) > 512000 || preg_match('~<!DOCTYPE|<!ENTITY~i', $svg)) {
            return null;
        }
        $doc = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $ok = $doc->loadXML($svg, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (!$ok || !$doc->documentElement || strtolower($doc->documentElement->localName) !== 'svg') {
            return null;
        }
        self::walk($doc->documentElement);
        $out = $doc->saveXML($doc->documentElement);
        return $out === false ? null : $out;
    }

    private static function walk(DOMElement $el): void
    {
        $remove = [];
        foreach ($el->childNodes as $c) {
            if ($c instanceof DOMElement) {
                if (!in_array(strtolower($c->localName), self::ELEMENTS, true)) {
                    $remove[] = $c;
                    continue;
                }
                self::walk($c);
            } elseif ($c->nodeType !== XML_TEXT_NODE) {
                $remove[] = $c;
            }
        }
        foreach ($remove as $r) {
            $el->removeChild($r);
        }
        $attrs = [];
        foreach ($el->attributes as $a) {
            $attrs[] = $a->nodeName;
        }
        foreach ($attrs as $name) {
            $l = strtolower($name);
            $v = $el->getAttribute($name);
            if (!in_array($l, self::ATTRS, true) || str_starts_with($l, 'on')) {
                $el->removeAttribute($name);
                continue;
            }
            if (in_array($l, ['href', 'xlink:href'], true) && !str_starts_with($v, '#')) {
                $el->removeAttribute($name);
                continue;
            }
            if (preg_match('~url\s*\(\s*[^#\s]|javascript:|data:|expression~i', $v)) {
                $el->removeAttribute($name);
            }
        }
    }
}
