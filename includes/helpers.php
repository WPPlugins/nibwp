<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Permission callback for every ability registered by this plugin.
 *
 * Requires a logged-in user with `manage_options`. Filterable so site owners
 * can tighten or loosen the gate per their security model.
 */
/**
 * Master switch for the MCP abilities. When off, no abilities are registered,
 * so the site exposes nothing over MCP. Default on.
 */
function nibwp_abilities_enabled(): bool
{
    return (bool) get_option('nibwp_abilities_enabled', true);
}

function nibwp_permission_callback(): bool
{
    $allowed = current_user_can('manage_options');
    /** @var bool $allowed */
    $allowed = (bool) apply_filters('nibwp_permission_callback', $allowed);
    return $allowed;
}

/**
 * Short, factual server-instructions string returned by the discover ability.
 * Reviewed for wp.org submission: no promotional language, no external URLs,
 * no references to paid tiers.
 */
function nibwp_build_server_instructions(): string
{
    $lines = [
        'NIBWP WordPress — Model Context Protocol server.',
        '',
        '## Environment',
        '',
        sprintf('WordPress %s on PHP %s. Locale: %s.', get_bloginfo('version'), PHP_VERSION, get_locale()),
        '',
        '## Conventions',
        '',
        'Prefer WordPress-native features when persisting data:',
        '- register_post_type for structured content',
        '- register_taxonomy for categorization',
        '- update_post_meta for additional fields on posts',
        '- update_option for site configuration',
        '- $wpdb only when the above are insufficient',
        '',
        'Use WordPress hooks, the template hierarchy, and REST API conventions.',
    ];
    return implode("\n", $lines);
}
