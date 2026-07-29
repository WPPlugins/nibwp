<?php

declare(strict_types=1);

/**
 * Ability: Discover Abilities (NIBWP replacement).
 *
 * Replaces the MCP Adapter's bundled discover-abilities tool so the response
 * includes NIBWP's environment/usage instructions alongside the list of
 * abilities. These used to be sent via the MCP initialize handshake's
 * server_description, but some clients drop that; returning them here
 * guarantees the agent sees them on first tool discovery.
 */

if (!defined('ABSPATH')) {
    exit();
}

$nibwp_existing_ability = wp_get_ability('mcp-adapter/discover-abilities');
if ($nibwp_existing_ability !== null) {
    wp_unregister_ability('mcp-adapter/discover-abilities');
}

if (wp_get_ability('mcp-adapter/discover-abilities') !== null) {
    return;
}

wp_register_ability('mcp-adapter/discover-abilities', [
    'label' => __('Discover Abilities', domain: 'nibwp'),
    'description' => __(
        'Discover all available WordPress abilities in the system. Returns a list of all registered abilities with their basic information, plus NIBWP environment instructions.',
        domain: 'nibwp',
    ),
    'category' => 'mcp-adapter',
    'output_schema' => [
        'type' => 'object',
        'properties' => [
            'nibwp_instructions' => [
                'type' => 'string',
                'description' => 'NIBWP environment and usage guidance for the agent.',
            ],
            'abilities' => [
                'type' => 'array',
                'items' => [
                    'type' => 'object',
                    'properties' => [
                        'name' => ['type' => 'string'],
                        'label' => ['type' => 'string'],
                        'description' => ['type' => 'string'],
                    ],
                    'required' => ['name', 'label', 'description'],
                ],
            ],
        ],
        'required' => ['nibwp_instructions', 'abilities'],
    ],
    'permission_callback' => static function (): bool|\WP_Error {
        if (!is_user_logged_in()) {
            return new \WP_Error('authentication_required', __('User must be authenticated to access this ability', 'nibwp'));
        }
        /** @var string $cap */
        /** Filter the capability required to discover NIBWP abilities. */
        $cap = apply_filters('nibwp_discover_abilities_capability', value: 'read');
        if (!current_user_can($cap)) {
            /* translators: %s: the required capability slug. */
            return new \WP_Error('insufficient_capability', sprintf(__('User lacks required capability: %s', 'nibwp'), $cap));
        }
        return true;
    },
    'execute_callback' => static function (): array {
        $ability_list = [];
        foreach (wp_get_abilities() as $ability) {
            $meta = $ability->get_meta();
            if (!($meta['mcp']['public'] ?? false)) {
                continue;
            }
            if (($meta['mcp']['type'] ?? 'tool') !== 'tool') {
                continue;
            }
            $ability_list[] = [
                'name' => $ability->get_name(),
                'label' => $ability->get_label(),
                'description' => $ability->get_description(),
            ];
        }

        return [
            'nibwp_instructions' => apply_filters(
                'nibwp_discover_abilities_instructions',
                nibwp_build_server_instructions(),
            ),
            'abilities' => $ability_list,
        ];
    },
    'meta' => [
        'annotations' => [
            'readonly' => true,
            'destructive' => false,
            'idempotent' => true,
        ],
        'mcp' => [
            'public' => true,
            'type' => 'tool',
        ],
    ],
]);
