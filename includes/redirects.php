<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit();
}

/**
 * Serves the redirects in the nibwp_redirects option, the list the SEO
 * redirect manager writes. Loaded in Free and Pro alike, so redirects keep
 * working after a downgrade or a lapsed licence.
 *
 * Paths match without the trailing slash and without case. A source with a
 * query string matches the full path and query; any other source matches the
 * path whatever the query.
 */
add_action('template_redirect', 'nibwp_serve_redirects', 1);

function nibwp_serve_redirects(): void
{
    $redirects = get_option('nibwp_redirects', []);
    if (!is_array($redirects) || $redirects === []) {
        return;
    }
    $uri   = isset($_SERVER['REQUEST_URI']) ? esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])) : '';
    $match = nibwp_match_redirect($redirects, $uri);
    if ($match === null) {
        return;
    }
    // ponytail: no hit counter, it would write the option on every redirect.
    wp_redirect($match['to'], $match['type'], 'NIBWP');
    exit();
}

/**
 * The redirect a request URI matches, or null.
 *
 * @param array<int|string, mixed> $redirects Rows of { source, target, type }.
 * @return array{to: string, type: int}|null
 */
function nibwp_match_redirect(array $redirects, string $request_uri): ?array
{
    $uri  = rawurldecode($request_uri);
    $path = (string) parse_url($uri, PHP_URL_PATH);
    $base = untrailingslashit((string) parse_url(home_url(), PHP_URL_PATH));
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }
    $here  = strtolower(untrailingslashit($path));
    $query = strtolower((string) parse_url($uri, PHP_URL_QUERY));

    foreach ($redirects as $row) {
        if (!is_array($row)) {
            continue;
        }
        $source = (string) ($row['source'] ?? '');
        $target = (string) ($row['target'] ?? '');
        if (!str_starts_with($source, '/') || $target === '') {
            continue;
        }
        $source    = strtolower($source);
        $has_query = str_contains($source, '?');
        if ($has_query) {
            [$source_path, $source_query] = explode('?', $source, 2);
            $hit = untrailingslashit($source_path) === $here && $source_query === $query;
        } else {
            $hit = untrailingslashit($source) === $here;
        }
        if (!$hit) {
            continue;
        }
        $to = str_starts_with($target, '/') && !str_starts_with($target, '//') ? home_url($target) : $target;
        // A path-only source sent to this same page would loop.
        if (!$has_query && strtolower(untrailingslashit($to)) === strtolower(untrailingslashit(home_url($path)))) {
            continue;
        }
        $type = (int) ($row['type'] ?? 301);
        return ['to' => $to, 'type' => in_array($type, [301, 302, 307], true) ? $type : 301];
    }
    return null;
}
