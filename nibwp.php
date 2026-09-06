<?php
/**
 * Plugin Name: NIBWP – WordPress MCP Server for Claude & AI Agents
 * Plugin URI: https://wordpress.org/plugins/nibwp/
 * Description: Secure MCP (Model Context Protocol) server for WordPress — let Claude, ChatGPT, Gemini and Cursor read and manage your site via core Application Passwords. No API keys, no account.
 * Version: 1.0.2
 * Requires at least: 6.9
 * Requires PHP: 8.0
 * Author: NIBWP
 * Author URI: https://nibwp.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: nibwp
 * Domain Path: /languages
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

if (!defined('NIBWP_VERSION')) {
    define('NIBWP_VERSION', '1.0.1');
}
if (!defined('NIBWP_PLUGIN_DIR')) {
    define('NIBWP_PLUGIN_DIR', plugin_dir_path(__FILE__));
}
if (!defined('NIBWP_PLUGIN_URL')) {
    define('NIBWP_PLUGIN_URL', plugin_dir_url(__FILE__));
}

/**
 * Helpers (permission callback + server-instructions string).
 */
require_once NIBWP_PLUGIN_DIR . 'includes/helpers.php';

/**
 * Composer autoloader — loads the bundled MCP adapter + JSON-schema library.
 */
$nibwp_autoload = NIBWP_PLUGIN_DIR . 'vendor/autoload_packages.php';
if (file_exists($nibwp_autoload)) {
    require_once $nibwp_autoload;
}

/**
 * Register ability categories + abilities.
 */
add_action('wp_abilities_api_categories_init', static function (): void {
    foreach ([
        'filesystem' => ['Filesystem', 'Server filesystem read operations (allow-listed).'],
        'memory'     => ['Memory',     'Per-site key/value memory store.'],
        'wordpress'  => ['WordPress',  'WordPress posts / terms / users / media / options / search.'],
        'mcp-adapter'=> ['MCP Adapter','MCP protocol-level abilities (discover).'],
    ] as $slug => [$label, $desc]) {
        if (wp_get_ability_category($slug) === null) {
            wp_register_ability_category($slug, [
                'label'       => $label,
                'description' => $desc,
            ]);
        }
    }
});

add_action('wp_abilities_api_init', static function (): void {
    if (!nibwp_abilities_enabled()) {
        return;
    }
    $dir = NIBWP_PLUGIN_DIR . 'includes/abilities/';
    foreach (['read-file', 'list-directory', 'discover-abilities', 'memory', 'wordpress-core'] as $f) {
        $abs = $dir . $f . '.php';
        if (file_exists($abs)) {
            require_once $abs;
        }
    }
});

/**
 * Admin UI — top-level NIBWP menu.
 */
require_once NIBWP_PLUGIN_DIR . 'includes/admin.php';
