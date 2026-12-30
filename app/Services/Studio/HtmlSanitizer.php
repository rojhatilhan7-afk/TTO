<?php

namespace App\Services\Studio;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Belge Stüdyosu ve PDF/HTML dışa aktarım için sunucu tarafı DOMDocument allowlist HTML temizleyici.
 * Script, iframe, SVG, event handler (on*), javascript:/data:/vbscript: URL ve tehlikeli CSS'i engeller;
 * kurumsal belge biçimlendirmesini (başlık, tablo, liste, hizalama, imza alanı, Türkçe karakterler) korur.
 */
class HtmlSanitizer
{
    /** İçeriğiyle birlikte tamamen silinecek tehlikeli etiketler */
    private const DROP_WITH_CONTENT = [
        'script', 'style', 'iframe', 'object', 'embed', 'svg', 'math',
        'form', 'input', 'button', 'textarea', 'select', 'option',
        'meta', 'link', 'base', 'applet', 'frame', 'frameset', 'noscript', 'template',
    ];

    /** İzin verilen güvenli belge etiketleri */
    private const ALLOWED_TAGS = [
        'p', 'div', 'span', 'br', 'hr',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup', 'mark', 'small', 'font',
        'blockquote', 'pre', 'code',
        'ul', 'ol', 'li',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'caption', 'colgroup', 'col',
        'a', 'img', 'figure', 'figcaption',
    ];

    /** Güvenli CSS özellikleri allowlist'i */
    private const ALLOWED_CSS_PROPS = [
        'color', 'background-color', 'background', 'text-align', 'text-decoration',
        'font-family', 'font-size', 'font-weight', 'font-style', 'line-height',
        'margin', 'margin-top', 'margin-bottom', 'margin-left', 'margin-right',
        'padding', 'padding-top', 'padding-bottom', 'padding-left', 'padding-right',
        'border', 'border-top', 'border-bottom', 'border-left', 'border-right',
        'border-collapse', 'border-spacing', 'border-radius',
        'width', 'max-width', 'min-width', 'height', 'min-height',
        'vertical-align', 'page-break-after', 'page-break-before', 'break-after', 'display',
    ];

    public static function clean(?string $html): string
    {
        $raw = (string) $html;
        if (trim($raw) === '') {
            return '';
        }

        try {
            $dom = new DOMDocument('1.0', 'UTF-8');
            $prevErrors = libxml_use_internal_errors(true);
            $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="__tto_root">'.$raw.'</div></body></html>';
            $loaded = $dom->loadHTML($wrapped, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            libxml_clear_errors();
            libxml_use_internal_errors($prevErrors);

            if (! $loaded) {
                return e(strip_tags($raw));
            }

            $root = $dom->getElementById('__tto_root');
            if (! $root) {
                return e(strip_tags($raw));
            }

            self::sanitizeNodeChildren($root);

            $output = '';
            foreach ($root->childNodes as $child) {
                $output .= $dom->saveHTML($child);
            }

            return $output;
        } catch (\Throwable) {
            // Fail-closed: ayrıştırma başarısız olursa ham HTML ASLA döndürülmez
            return e(strip_tags($raw));
        }
    }

    private static function sanitizeNodeChildren(DOMNode $parent): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $node) {
            if ($node->nodeType === XML_COMMENT_NODE || $node->nodeType === XML_PI_NODE) {
                $parent->removeChild($node);
                continue;
            }

            if ($node->nodeType !== XML_ELEMENT_NODE || ! $node instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($node->tagName);

            if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                $parent->removeChild($node);
                continue;
            }

            // Önce alt düğümleri temizle
            self::sanitizeNodeChildren($node);

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                // Bilinmeyen etiketi soy, yalnızca güvenli çocuklarını koru
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);
                continue;
            }

            self::sanitizeAttributes($node, $tag);
        }
    }

    private static function sanitizeAttributes(DOMElement $el, string $tag): void
    {
        $allowedByTag = [
            'a' => ['href', 'target', 'rel', 'title', 'style', 'class'],
            'img' => ['src', 'alt', 'width', 'height', 'style', 'class', 'title'],
            'table' => ['border', 'cellpadding', 'cellspacing', 'width', 'style', 'class', 'align'],
            'td' => ['colspan', 'rowspan', 'width', 'height', 'align', 'valign', 'style', 'class'],
            'th' => ['colspan', 'rowspan', 'width', 'height', 'align', 'valign', 'scope', 'style', 'class'],
            'col' => ['span', 'width', 'style'],
            'font' => ['face', 'size', 'color', 'style'],
        ];
        $globalAllowed = ['style', 'align', 'dir', 'title', 'class'];
        $allowedAttrs = $allowedByTag[$tag] ?? $globalAllowed;

        $toRemove = [];
        foreach ($el->attributes as $attr) {
            $name = strtolower($attr->nodeName);
            $val = $attr->nodeValue;

            // Tüm event handler (on*) ve izin verilmeyen öznitelikler reddedilir
            if (str_starts_with($name, 'on') || ! in_array($name, $allowedAttrs, true)) {
                $toRemove[] = $attr->nodeName;
                continue;
            }

            if ($name === 'href') {
                if (! self::isSafeHref($val)) {
                    $toRemove[] = $attr->nodeName;
                }
                continue;
            }

            if ($name === 'src') {
                if (! self::isSafeImgSrc($val)) {
                    $toRemove[] = $attr->nodeName;
                }
                continue;
            }

            if ($name === 'style') {
                $cleanStyle = self::sanitizeStyle($val);
                if ($cleanStyle === '') {
                    $toRemove[] = $attr->nodeName;
                } else {
                    $el->setAttribute('style', $cleanStyle);
                }
                continue;
            }

            if ($name === 'class') {
                $cleanClass = trim(preg_replace('/[^a-zA-Z0-9_\-\s]/', '', $val) ?? '');
                if ($cleanClass === '') {
                    $toRemove[] = $attr->nodeName;
                } else {
                    $el->setAttribute('class', $cleanClass);
                }
                continue;
            }

            if ($name === 'target') {
                if ($val === '_blank') {
                    $el->setAttribute('rel', 'noopener noreferrer');
                } else {
                    $toRemove[] = $attr->nodeName;
                }
            }
        }

        foreach ($toRemove as $attrName) {
            $el->removeAttribute($attrName);
        }
    }

    private static function isSafeHref(string $raw): bool
    {
        $decoded = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalized = preg_replace('/[\x00-\x20\x7F]+/', '', trim($decoded)) ?? '';
        if ($normalized === '' || str_starts_with($normalized, '//')) {
            return false;
        }
        if (str_starts_with($normalized, '/') || str_starts_with($normalized, '#')) {
            return true;
        }

        return (bool) preg_match('/^(https?:\/\/|mailto:)/i', $normalized);
    }

    private static function isSafeImgSrc(string $raw): bool
    {
        $decoded = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalized = preg_replace('/[\x00-\x20\x7F]+/', '', trim($decoded)) ?? '';
        if ($normalized === '' || str_starts_with($normalized, '//')) {
            return false;
        }
        if (str_starts_with($normalized, '/')) {
            return true;
        }
        if (preg_match('/^https?:\/\//i', $normalized)) {
            return true;
        }

        // Yalnızca güvenli raster data-uri görselleri (SVG data-uri engelli)
        return (bool) preg_match('/^data:image\/(png|jpeg|jpg|gif|webp);base64,[a-zA-Z0-9+\/=]+$/i', $normalized);
    }

    private static function sanitizeStyle(string $style): string
    {
        $lower = strtolower(html_entity_decode($style, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if (preg_match('/(expression|javascript|vbscript|url\s*\(|@import|-moz-binding|behavior\s*:)/i', $lower)) {
            return '';
        }

        $safeDecls = [];
        foreach (explode(';', $style) as $decl) {
            if (! str_contains($decl, ':')) {
                continue;
            }
            [$prop, $val] = array_map('trim', explode(':', $decl, 2));
            $propLower = strtolower($prop);
            if (! in_array($propLower, self::ALLOWED_CSS_PROPS, true) || $val === '') {
                continue;
            }
            if (preg_match('/(expression|javascript|vbscript|url\s*\(|@import)/i', $val)) {
                continue;
            }
            $safeDecls[] = $propLower.': '.$val;
        }

        return implode('; ', $safeDecls);
    }
}
