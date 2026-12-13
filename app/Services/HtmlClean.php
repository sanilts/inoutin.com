<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Keeps blog post HTML to a safe, simple set: paragraphs, headings, lists, quotes, links, our own images.
 * Everything else (scripts, styles, classes, other sites' images, event handlers) is removed.
 */
final class HtmlClean
{
    private const ALLOWED = ['p', 'h2', 'h3', 'h4', 'strong', 'em', 'u', 's', 'a', 'ul', 'ol', 'li', 'blockquote', 'figure', 'figcaption', 'img', 'br', 'hr', 'table', 'thead', 'tbody', 'tr', 'th', 'td'];
    private const RENAME = ['b' => 'strong', 'i' => 'em', 'h1' => 'h2', 'h5' => 'h4', 'h6' => 'h4', 'div' => 'p', 'section' => 'p', 'article' => 'p', 'strike' => 's', 'del' => 's'];
    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'select', 'textarea', 'svg', 'math', 'noscript', 'template', 'link', 'meta', 'head', 'title', 'video', 'audio', 'canvas'];

    public static function post(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }
        $doc = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><div id="root">' . $html . '</div>', LIBXML_NONET | LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $root = $doc->getElementById('root');
        if (!$root) {
            return '';
        }
        self::walk($doc, $root);
        $out = '';
        foreach (iterator_to_array($root->childNodes) as $n) {
            $out .= $doc->saveHTML($n);
        }
        // tidy: no empty paragraphs, no em dashes in our copy
        $out = (string) preg_replace('#<p>(\s|&nbsp;|<br>)*</p>#u', '', $out);
        $out = (string) preg_replace('/\s*(—|&mdash;)\s*/u', ', ', $out);
        return trim($out);
    }

    /** Plain text of some HTML, for excerpts, reading time and search descriptions */
    public static function text(string $html): string
    {
        $t = html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '</li>', '</h2>', '</h3>'], ["\n", "\n", "\n", "\n", "\n"], $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim((string) preg_replace('/[ \t]+/u', ' ', (string) preg_replace("/\n{2,}/", "\n", $t)));
    }

    private static function walk(\DOMDocument $doc, \DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof \DOMComment) {
                $node->removeChild($child);
                continue;
            }
            if (!$child instanceof \DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);
            if (in_array($tag, self::DROP, true)) {
                $node->removeChild($child);
                continue;
            }
            if (isset(self::RENAME[$tag])) {
                $child = self::rename($doc, $child, self::RENAME[$tag]);
                $tag = self::RENAME[$tag];
            }
            self::walk($doc, $child);
            if (!in_array($tag, self::ALLOWED, true)) {
                // keep the text, lose the tag (span, font and the like)
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }
            self::attributes($child, $tag);
            if ($tag === 'img' && !$child->hasAttribute('src')) {
                $node->removeChild($child);
            }
        }
    }

    private static function attributes(\DOMElement $el, string $tag): void
    {
        $keep = [];
        if ($tag === 'a') {
            $href = trim((string) $el->getAttribute('href'));
            if (preg_match('#^(https?://|/(?!/)|mailto:|\#)#i', $href)) {
                $keep['href'] = $href;
                if (preg_match('#^https?://#i', $href) && !preg_match('#^https?://(www\.)?inoutin\.com(/|$)#i', $href)) {
                    $keep['rel'] = 'noopener';
                    $keep['target'] = '_blank';
                }
            }
        } elseif ($tag === 'img') {
            $src = trim((string) $el->getAttribute('src'));
            if (preg_match('#^/media/b/[a-z0-9-]+\.jpg$#', $src)) { // only photos uploaded to our own blog
                $keep['src'] = $src;
                $keep['alt'] = mb_substr(trim((string) $el->getAttribute('alt')), 0, 200);
                foreach (['width', 'height'] as $d) {
                    if (ctype_digit($el->getAttribute($d)) && (int) $el->getAttribute($d) <= 4000) {
                        $keep[$d] = $el->getAttribute($d);
                    }
                }
                $keep['loading'] = 'lazy';
                $keep['decoding'] = 'async';
            }
        } elseif (in_array($tag, ['th', 'td'], true)) {
            foreach (['colspan', 'rowspan'] as $a) {
                if (ctype_digit($el->getAttribute($a))) {
                    $keep[$a] = $el->getAttribute($a);
                }
            }
        }
        foreach (iterator_to_array($el->attributes) as $attr) {
            $el->removeAttribute($attr->nodeName);
        }
        foreach ($keep as $k => $v) {
            $el->setAttribute($k, $v);
        }
    }

    private static function rename(\DOMDocument $doc, \DOMElement $el, string $to): \DOMElement
    {
        $new = $doc->createElement($to);
        while ($el->firstChild) {
            $new->appendChild($el->firstChild);
        }
        $el->parentNode->replaceChild($new, $el);
        return $new;
    }
}
