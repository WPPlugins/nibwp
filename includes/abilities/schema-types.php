<?php

/**
 * Every node of a NIBWP ability schema gets a `type`.
 *
 * WordPress checks ability input and output with rest_validate_value_from_schema()
 * and rest_sanitize_value_from_schema(), and both read $schema['type'] unguarded.
 * A property declared with only a description, meaning "any value" (an option
 * value, a meta value, an integration's `data`), printed "Undefined array key
 * type" from wp-includes/rest-api.php each time the ability ran.
 *
 * WordPress has no "any" type, so an untyped node gets every type. String comes
 * first: core picks the first type a value fits, and "5" or "a,b" must stay
 * strings rather than be recast as a number or a list.
 */

defined('ABSPATH') || exit;

function nibwp_schema_fill_types(array $schema): array
{
    if (!isset($schema['type']) && !isset($schema['anyOf']) && !isset($schema['oneOf'])) {
        $schema['type'] = ['string', 'integer', 'number', 'boolean', 'array', 'object', 'null'];
    }

    foreach (['properties', 'patternProperties'] as $key) {
        if (isset($schema[$key]) && is_array($schema[$key])) {
            foreach ($schema[$key] as $name => $sub) {
                if (is_array($sub)) {
                    $schema[$key][$name] = nibwp_schema_fill_types($sub);
                }
            }
        }
    }

    foreach (['items', 'additionalProperties'] as $key) {
        if (isset($schema[$key]) && is_array($schema[$key])) {
            $schema[$key] = nibwp_schema_fill_types($schema[$key]);
        }
    }

    return $schema;
}

add_filter('wp_register_ability_args', static function ($args, $name) {
    if (!is_array($args) || !str_starts_with((string) $name, 'nibwp/')) {
        return $args;
    }

    foreach (['input_schema', 'output_schema'] as $key) {
        if (!empty($args[$key]) && is_array($args[$key])) {
            $args[$key] = nibwp_schema_fill_types($args[$key]);
        }
    }

    return $args;
}, 10, 2);
