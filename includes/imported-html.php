<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit();
}

/**
 * HTML copied from a web page or pasted in, cleaned before a converter turns
 * it into builder elements, so nothing it carries can run code on the site or
 * pull files from another server unseen.
 *
 * Removed: script, noscript, object, embed, applet, frame, frameset, base,
 * SVG foreignObject, iframes other than YouTube and Vimeo players; every on*
 * attribute, srcdoc, form actions; javascript:, vbscript: and data: links
 * (data: images stay as images); CSS @import, expression(), behavior,
 * -moz-binding and url(javascript:…), in style attributes and <style> alike.
 */

/** @return array{html: string, removed: array<string, int>} */
function nibwp_clean_imported_html(string $html): array
{
    $removed = [];
    if (trim($html) === '' || !class_exists('DOMDocument')) {
        return ['html' => $html, 'removed' => $removed];
    }
    $note = static function (string $what) use (&$removed): void {
        $removed[$what] = ($removed[$what] ?? 0) + 1;
    };

    $doc = new DOMDocument();
    $prev = libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8" ?><div id="nibwp-clean-root">' . $html . '</div>', LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);
    $root = $doc->getElementById('nibwp-clean-root');
    if (!$root) {
        return ['html' => '', 'removed' => ['unreadable HTML' => 1]];
    }

    $drop = ['script', 'noscript', 'object', 'embed', 'applet', 'frame', 'frameset', 'base', 'foreignobject'];
    $urlAttrs = ['href', 'src', 'xlink:href', 'action', 'formaction', 'poster', 'data', 'background', 'cite', 'longdesc', 'srcset', 'imagesrcset'];
    $media = ['src', 'srcset', 'imagesrcset', 'poster'];

    $els = [];
    foreach ($root->getElementsByTagName('*') as $el) {
        $els[] = $el;
    }
    foreach ($els as $el) {
        if (!$el->parentNode) {
            continue;
        }
        $tag = strtolower($el->nodeName);
        if (in_array($tag, $drop, true)) {
            $el->parentNode->removeChild($el);
            $note('<' . $tag . '>');
            continue;
        }
        if ($tag === 'iframe' && !preg_match('#^(?:https:)?//(?:www\.)?(?:youtube\.com|youtube-nocookie\.com|player\.vimeo\.com)/#i', trim($el->getAttribute('src')))) {
            $el->parentNode->removeChild($el);
            $note('<iframe>');
            continue;
        }
        if ($tag === 'style') {
            $el->textContent = nibwp_clean_imported_css($el->textContent, $note);
            continue;
        }
        $names = [];
        foreach ($el->attributes as $a) {
            $names[] = $a->nodeName;
        }
        foreach ($names as $name) {
            $n = strtolower($name);
            $v = $el->getAttribute($name);
            if (str_starts_with($n, 'on') || in_array($n, ['srcdoc', 'action', 'formaction'], true)) {
                $el->removeAttribute($name);
                $note(str_starts_with($n, 'on') ? 'event handlers (on…)' : $n);
                continue;
            }
            if ($n === 'style') {
                $el->setAttribute($name, nibwp_clean_imported_css($v, $note));
                continue;
            }
            if (in_array($n, $urlAttrs, true)) {
                $parts = str_contains($n, 'srcset') ? array_map(static fn($p) => preg_split('/\s+/', trim($p))[0] ?? '', explode(',', $v)) : [$v];
                foreach ($parts as $u) {
                    if (nibwp_imported_url_is_unsafe($u, in_array($n, $media, true))) {
                        $el->removeAttribute($name);
                        $note('unsafe links');
                        break;
                    }
                }
            }
        }
    }

    // libxml percent-encodes these on save, which breaks dynamic-data tokens
    // such as [[[wp.site_url]]]; they go out as placeholders and come back as written.
    $keep = [];
    foreach ($root->getElementsByTagName('*') as $el) {
        foreach (['href', 'src', 'name'] as $a) {
            if ($el->hasAttribute($a)) {
                $id = 'nibwp-keep-' . count($keep) . '-';
                $keep[$id] = htmlspecialchars($el->getAttribute($a), ENT_QUOTES, 'UTF-8');
                $el->setAttribute($a, $id);
            }
        }
    }
    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $doc->saveHTML($child);
    }

    return ['html' => strtr($out, $keep), 'removed' => $removed];
}

/** A URL that runs code or smuggles a document: javascript:, vbscript:, data: (images allowed where an image goes). */
function nibwp_imported_url_is_unsafe(string $url, bool $image_slot = false): bool
{
    $u = strtolower((string) preg_replace('/[\x00-\x20]+/', '', html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    if (preg_match('/^(?:javascript|vbscript|livescript|mocha):/', $u)) {
        return true;
    }
    if (str_starts_with($u, 'data:')) {
        return !($image_slot && preg_match('#^data:image/(?:png|jpe?g|gif|webp|avif|svg\+xml)[;,]#', $u));
    }

    return false;
}

/** CSS without imports, expressions, bindings or script URLs. */
function nibwp_clean_imported_css(string $css, ?callable $note = null): string
{
    $rules = [
        '/@import\b[^;]*;?/i' => '',
        '/expression\s*\(/i' => 'none(',
        '/(?:behavior|-moz-binding)\s*:[^;}"]*/i' => '',
        '/url\(\s*([\'"]?)\s*(?:javascript|vbscript|data:(?!image\/))[^)]*\)/i' => 'none',
    ];
    $out = $css;
    foreach ($rules as $re => $to) {
        $out = (string) preg_replace($re, $to, $out, -1, $n);
        if ($n && $note) {
            $note('unsafe CSS');
        }
    }

    return $out;
}

/**
 * Same safety for a tree an agent built from copied HTML (Bricks elements,
 * Etch blocks): drops on* keys, script links, and on*= / script links inside
 * markup strings. Component scripts and code elements are left alone: those
 * are the user's own code, not something a copied page brought in.
 *
 * @return array<string, int> what was removed
 */
function nibwp_clean_imported_payload(array &$data): array
{
    $removed = [];
    $add = static function (string $what, int $n = 1) use (&$removed): void {
        $removed[$what] = ($removed[$what] ?? 0) + $n;
    };
    $is_on = static fn($s): bool => is_string($s) && (bool) preg_match('/^\s*on[a-z]+\s*$/i', $s);
    $walk = static function (array &$node) use (&$walk, $add, $is_on): void {
        $list = array_is_list($node);
        foreach (array_keys($node) as $k) {
            $v = &$node[$k];
            if (is_array($v)) {
                if ($is_on($v['name'] ?? null) && array_key_exists('value', $v)) {
                    unset($node[$k]);
                    $add('event handlers (on…)');
                } else {
                    $walk($v);
                }
            } elseif (is_string($v) && !in_array($k, ['code', 'script', 'js', 'javascriptCode'], true)) {
                if ($is_on($k)) {
                    unset($node[$k]);
                    $add('event handlers (on…)');
                } elseif (nibwp_imported_url_is_unsafe($v, true)) {
                    unset($node[$k]);
                    $add('unsafe links');
                } elseif (preg_match('/<[a-z]/i', $v)) {
                    do {
                        $v = (string) preg_replace('/(<[a-z][^>]*?)\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '$1', $v, -1, $n1);
                        $v = (string) preg_replace('/(<[a-z][^>]*?\s(?:href|src|xlink:href|action|formaction)\s*=\s*)(["\']?)\s*(?:javascript|vbscript)\s*:[^"\'>]*\2/i', '$1$2#$2', $v, -1, $n2);
                        $n1 && $add('event handlers (on…)', $n1);
                        $n2 && $add('unsafe links', $n2);
                    } while ($n1 + $n2 > 0);
                }
            }
            unset($v);
        }
        if ($list) {
            $node = array_values($node);
        }
    };
    $walk($data);

    return $removed;
}

/** One line for a converter's warnings, or '' when nothing was removed. */
function nibwp_imported_html_note(array $removed): string
{
    if ($removed === []) {
        return '';
    }
    $parts = [];
    foreach ($removed as $what => $n) {
        $parts[] = $n . ' × ' . $what;
    }

    return 'Removed for safety before converting: ' . implode(', ', $parts) . '. Copied pages never bring code or outside embeds into the site.';
}
