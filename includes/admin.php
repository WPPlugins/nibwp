<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

add_action('admin_menu', 'nibwp_admin_register_admin_menu');
add_action('admin_enqueue_scripts', 'nibwp_admin_admin_assets');

// Constrain the top-level menu icon to 20x20 on every admin page (the menu is
// global, so this can't live in the page-gated asset loader above).
function nibwp_admin_menu_icon_style(): void
{
    wp_enqueue_style('nibwp-menu-icon', NIBWP_PLUGIN_URL . 'assets/css/admin-menu.css', [], NIBWP_VERSION);
}
add_action('admin_enqueue_scripts', 'nibwp_admin_menu_icon_style');

function nibwp_admin_register_admin_menu(): void
{
    $icon = NIBWP_PLUGIN_URL . 'assets/nibwp-icon.svg';
    add_menu_page(
        __('NIBWP', 'nibwp'),
        __('NIBWP', 'nibwp'),
        'manage_options',
        'nibwp',
        'nibwp_admin_render_dashboard',
        $icon,
        80
    );
    add_submenu_page('nibwp', __('Dashboard',    'nibwp'), __('Dashboard',    'nibwp'), 'manage_options', 'nibwp',           'nibwp_admin_render_dashboard');
    add_submenu_page('nibwp', __('Connect',      'nibwp'), __('Connect',      'nibwp'), 'manage_options', 'nibwp-wordpress-connect',   'nibwp_admin_render_connect');
    add_submenu_page('nibwp', __('AI Abilities', 'nibwp'), __('AI Abilities', 'nibwp'), 'manage_options', 'nibwp-wordpress-abilities', 'nibwp_admin_render_abilities');
    add_submenu_page('nibwp', __('Memory',       'nibwp'), __('Memory',       'nibwp'), 'manage_options', 'nibwp-wordpress-memory',    'nibwp_admin_render_memory');
    add_submenu_page('nibwp', __('How-To',       'nibwp'), __('How-To',       'nibwp'), 'manage_options', 'nibwp-wordpress-how-to',    'nibwp_admin_render_howto');
}

function nibwp_admin_admin_assets(string $hook): void
{
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check of WP's own admin page slug to decide whether to enqueue assets; no state change.
    $page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : '';
    if (!str_starts_with($page, 'nibwp')) {
        return;
    }
    wp_enqueue_style('nibwp-admin', NIBWP_PLUGIN_URL . 'assets/css/admin.css', [], NIBWP_VERSION);

    // Shell behaviour (theme toggle, mobile nav, copy buttons). Registered with
    // a false src so it ships inline only — no separate JS asset in the zip.
    wp_register_script('nibwp-admin', false, [], NIBWP_VERSION, true);
    wp_enqueue_script('nibwp-admin');
    $js = <<<'JS'
(function(){
    var t = document.getElementById('nm-theme-toggle');
    if (t) t.addEventListener('click', function(){
        document.documentElement.classList.toggle('nm-dark');
        try { localStorage.setItem('nibwp-theme', document.documentElement.classList.contains('nm-dark') ? 'dark' : 'light'); } catch(e){}
    });
    try { if (localStorage.getItem('nibwp-theme') === 'dark') document.documentElement.classList.add('nm-dark'); } catch(e){}
    var m = document.getElementById('nm-menu-toggle'), s = document.getElementById('nm-sidebar');
    if (m && s) m.addEventListener('click', function(){ s.classList.toggle('is-open'); });
    document.addEventListener('click', function(e){
        var btn = e.target.closest('.nm-copy');
        if (!btn) return;
        var target = document.querySelector(btn.dataset.target);
        if (!target) return;
        navigator.clipboard.writeText(target.textContent.trim()).then(function(){
            var orig = btn.textContent;
            btn.textContent = 'Copied!';
            setTimeout(function(){ btn.textContent = orig; }, 1500);
        });
    });
    // Dismiss the upsell banner (optimistic hide + persist per-user).
    document.addEventListener('click', function(e){
        var x = e.target.closest('.nm-banner__close');
        if (!x) return;
        var banner = x.closest('.nm-banner');
        if (banner) banner.remove();
        if (!window.NIBWP_LTD) return;
        var body = new URLSearchParams({ action: 'nibwp_dismiss_ltd', _wpnonce: window.NIBWP_LTD.nonce });
        try { fetch(window.NIBWP_LTD.ajax, { method: 'POST', credentials: 'same-origin', body: body }); } catch(err){}
    });
})();
JS;
    wp_localize_script('nibwp-admin', 'NIBWP_LTD', [
        'ajax'  => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('nibwp_dismiss_ltd'),
    ]);
    wp_add_inline_script('nibwp-admin', $js);
}

/**
 * Persist dismissal of the upsell banner per-user (survives reloads/devices).
 */
function nibwp_admin_dismiss_ltd(): void
{
    if (!check_ajax_referer('nibwp_dismiss_ltd', '_wpnonce', false) || !current_user_can('manage_options')) {
        wp_send_json_error(null, 403);
    }
    update_user_meta(get_current_user_id(), 'nibwp_ltd_dismissed', 1);
    wp_send_json_success();
}
add_action('wp_ajax_nibwp_dismiss_ltd', 'nibwp_admin_dismiss_ltd');

/**
 * Dismissible founder-LTD / Pro upsell banner, shown on the plugin's own pages
 * until the user dismisses it.
 */
function nibwp_admin_render_upsell_banner(): void
{
    if (get_user_meta(get_current_user_id(), 'nibwp_ltd_dismissed', true)) {
        return;
    }
    $pro = [
        __('All typed AI abilities — read & write your whole site', 'nibwp'),
        __('30+ premium integrations — WooCommerce, ACF, SEO, every builder', 'nibwp'),
        __('Workflows + AI Jobs with a full audit log', 'nibwp'),
        __('1-click setup for 15+ AI clients & granular permissions', 'nibwp'),
        __('Priority email support', 'nibwp'),
    ];
    $bundle = [
        __('Everything in Pro', 'nibwp'),
        __('All Pro Skills — Bricks, Elementor, EtchWP & ACSS', 'nibwp'),
        __('Figma Studio — turn Figma frames into real WordPress builds', 'nibwp'),
        __('Future Skills auto-unlock, free forever', 'nibwp'),
    ];
    ?>
    <div class="nm-banner" role="complementary">
        <button type="button" class="nm-banner__close" aria-label="<?php esc_attr_e('Dismiss', 'nibwp'); ?>">&times;</button>
        <div class="nm-banner__head">
            <span class="nm-banner__badge"><?php esc_html_e('FOUNDER EARLY-BIRD · LIFETIME', 'nibwp'); ?></span>
            <h3 class="nm-banner__title"><?php esc_html_e('Run your entire website just by talking to your AI agent', 'nibwp'); ?></h3>
            <p class="nm-banner__sub"><?php esc_html_e('Create, manage and maintain your WordPress site hands-free — tell your agent what you want and it does it directly on your site. No dashboards, no copy-paste.', 'nibwp'); ?></p>
        </div>
        <div class="nm-banner__grid">
            <div class="nm-banner__col">
                <div class="nm-banner__col-h"><?php esc_html_e('NIBWP Pro', 'nibwp'); ?></div>
                <ul class="nm-banner__list">
                    <?php foreach ($pro as $f): ?><li><?php echo esc_html($f); ?></li><?php endforeach; ?>
                </ul>
            </div>
            <div class="nm-banner__col nm-banner__col--bundle">
                <div class="nm-banner__col-h"><?php esc_html_e('Bundle', 'nibwp'); ?> <span class="nm-banner__best"><?php esc_html_e('BEST VALUE', 'nibwp'); ?></span></div>
                <ul class="nm-banner__list">
                    <?php foreach ($bundle as $f): ?><li><?php echo esc_html($f); ?></li><?php endforeach; ?>
                </ul>
            </div>
        </div>
        <div class="nm-banner__foot">
            <p class="nm-banner__fomo"><?php esc_html_e('Founder pricing — limited early-bird seats. Your price is locked for life. Ends soon.', 'nibwp'); ?></p>
            <div class="nm-banner__cta">
                <a class="nm-btn nm-btn--primary" href="https://nibwp.com/early-bird/" target="_blank" rel="noopener"><?php esc_html_e('Claim my Founder Deal →', 'nibwp'); ?></a>
                <a class="nm-btn nm-banner__ghost" href="https://nibwp.com/pricing" target="_blank" rel="noopener"><?php esc_html_e('Compare plans', 'nibwp'); ?></a>
            </div>
        </div>
    </div>
    <?php
}

/**
 * Allow-list of SVG tags/attributes for the inline nav + topbar icons so they
 * can be passed through wp_kses() on output.
 *
 * @return array<string, array<string, bool>>
 */
function nibwp_admin_allowed_svg_tags(): array
{
    $attrs = [
        'xmlns'           => true,
        'viewbox'         => true,
        'width'           => true,
        'height'          => true,
        'fill'            => true,
        'stroke'          => true,
        'stroke-width'    => true,
        'stroke-linecap'  => true,
        'stroke-linejoin' => true,
        'class'           => true,
        'aria-hidden'     => true,
        'focusable'       => true,
        'd'               => true,
        'x'               => true,
        'y'               => true,
        'rx'              => true,
        'ry'              => true,
        'cx'              => true,
        'cy'              => true,
        'r'               => true,
        'x1'              => true,
        'y1'              => true,
        'x2'              => true,
        'y2'              => true,
        'points'          => true,
    ];

    return [
        'svg'      => $attrs,
        'g'        => $attrs,
        'path'     => $attrs,
        'rect'     => $attrs,
        'circle'   => $attrs,
        'line'     => $attrs,
        'polyline' => $attrs,
        'polygon'  => $attrs,
    ];
}

/**
 * Render the NIBWP shell (sidebar + topbar + content opener).
 * Mirrors the look of the main NIBWP plugin's admin app but stripped of
 * license / skills / integrations / sandbox / audit-log nav items.
 */
function nibwp_admin_render_shell_open(string $current_page): void
{
    $abilities_count = function_exists('wp_get_abilities') ? count(array_filter(
        wp_get_abilities(),
        static fn ($a) => (bool) (($a->get_meta()['mcp']['public']) ?? false),
    )) : 0;
    $memory_count = count((array) get_option('nibwp_memory_store', []));
    $logo_url = NIBWP_PLUGIN_URL . 'assets/nibwp-logo.svg';

    $nav_items = [
        [
            'section' => '',
            'items' => [
                ['slug' => 'nibwp', 'label' => __('Dashboard', 'nibwp'), 'icon' => '<svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="2" y="2" width="5.5" height="5.5" rx="1.2"/><rect x="10.5" y="2" width="5.5" height="5.5" rx="1.2"/><rect x="2" y="10.5" width="5.5" height="5.5" rx="1.2"/><rect x="10.5" y="10.5" width="5.5" height="5.5" rx="1.2"/></svg>'],
                ['slug' => 'nibwp-wordpress-connect',   'label' => __('Connect',   'nibwp'), 'icon' => '<svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M9 2v4M5.5 4.5L7 6m4 0l1.5-1.5M3 9h12"/><path d="M5 10a4 4 0 008 0"/></svg>'],
                ['slug' => 'nibwp-wordpress-abilities', 'label' => __('AI Abilities', 'nibwp'), 'icon' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3.5 13.6 8 18 9.5 13.6 11 12 15.5 10.4 11 6 9.5 10.4 8 12 3.5Z"/><path d="M19 4v3M17.5 5.5h3M5 17v3M3.5 18.5h3"/></svg>'],
            ],
        ],
        [
            'section' => __('DATA', 'nibwp'),
            'items' => [
                ['slug' => 'nibwp-wordpress-memory', 'label' => __('Memory', 'nibwp'), 'icon' => '<svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="2" width="12" height="14" rx="1.5"/><path d="M6 2v14M12 2v14M3 9h12"/></svg>'],
            ],
        ],
        [
            'section' => __('HELP', 'nibwp'),
            'items' => [
                ['slug' => 'nibwp-wordpress-how-to', 'label' => __('How-To', 'nibwp'), 'icon' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 015.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>'],
            ],
        ],
    ];
    ?>
    <div class="nm-app">
        <aside class="nm-sidebar" id="nm-sidebar">
            <div class="nm-sidebar__inner">
                <a class="nm-sidebar__logo" href="<?php echo esc_url(admin_url('admin.php?page=nibwp-wordpress')); ?>">
                    <div class="nm-logo-icon">
                        <?php if (file_exists(NIBWP_PLUGIN_DIR . 'assets/nibwp-logo.svg')): ?>
                            <img src="<?php echo esc_url($logo_url); ?>" alt="NIBWP">
                        <?php else: ?>
                            <strong>NIBWP</strong>
                        <?php endif; ?>
                    </div>
                    <div class="nm-logo-sub"><?php esc_html_e('MODEL CONTEXT PROTOCOL FOR WORDPRESS', 'nibwp'); ?></div>
                </a>
                <nav class="nm-nav" aria-label="NIBWP navigation">
                    <?php foreach ($nav_items as $group): ?>
                        <?php if ($group['section'] !== ''): ?>
                            <div class="nm-nav-section"><?php echo esc_html($group['section']); ?></div>
                        <?php endif; ?>
                        <?php foreach ($group['items'] as $item): ?>
                            <a href="<?php echo esc_url(admin_url('admin.php?page=' . $item['slug'])); ?>"
                               class="nm-nav-item <?php echo $current_page === $item['slug'] ? 'is-active' : ''; ?>">
                                <span class="nm-nav-item__icon"><?php echo wp_kses($item['icon'], nibwp_admin_allowed_svg_tags()); ?></span>
                                <span class="nm-nav-item__label"><?php echo esc_html($item['label']); ?></span>
                            </a>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </nav>
                <div class="nm-sidebar__footer">
                    <div class="nm-sidebar__credits">
                        <span class="lbl"><span class="dot"></span><?php esc_html_e('ABILITIES', 'nibwp'); ?></span>
                        <span class="num"><?php echo (int) $abilities_count; ?></span>
                    </div>
                    <div class="nm-sidebar__version">v<?php echo esc_html(NIBWP_VERSION); ?></div>
                </div>
            </div>
        </aside>

        <div class="nm-main">
            <header class="nm-topbar">
                <button type="button" class="nm-icon-btn nm-topbar__menu-btn" id="nm-menu-toggle" aria-label="<?php esc_attr_e('Toggle navigation', 'nibwp'); ?>">
                    <svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M3 5h12M3 9h12M3 13h12"/></svg>
                </button>

                <div class="nm-topbar__actions" style="margin-left:auto;">
                    <span class="nm-topbar-status is-on"><?php esc_html_e('MCP ON', 'nibwp'); ?></span>
                    <span class="nm-topbar-chip"><?php esc_html_e('Abilities:', 'nibwp'); ?> <strong><?php echo (int) $abilities_count; ?></strong></span>
                    <span class="nm-topbar-chip"><?php esc_html_e('Memory:', 'nibwp'); ?> <strong><?php echo (int) $memory_count; ?></strong></span>
                    <button type="button" class="nm-icon-btn" id="nm-theme-toggle" aria-label="<?php esc_attr_e('Toggle dark mode', 'nibwp'); ?>">
                        <svg class="nm-sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
                        <svg class="nm-moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/></svg>
                    </button>
                </div>
            </header>
            <div class="nm-content">
    <?php
    if ($current_page === 'nibwp') { // Dashboard only.
        nibwp_admin_render_upsell_banner();
    }
}

function nibwp_admin_render_shell_close(): void
{
    ?>
            </div>
        </div>
    </div>
    <?php
}

/**
 * Stash a one-shot password generated this request so the Connect page can
 * display it inline after a POST (and only this request — never persisted).
 */
function nibwp_admin_new_app_password_storage(?string $set = null): ?string
{
    static $pw = null;
    if ($set !== null) {
        $pw = $set;
    }
    return $pw;
}

function nibwp_admin_handle_create_app_password(): void
{
    if (!isset($_POST['nibwp_create_app_pw']) || !check_admin_referer('nibwp_create_app_pw')) {
        return;
    }
    if (!current_user_can('manage_options')) {
        return;
    }
    if (!class_exists('WP_Application_Passwords') || !wp_is_application_passwords_available()) {
        return;
    }
    $name = trim(sanitize_text_field((string) wp_unslash($_POST['nibwp_app_pw_name'] ?? '')));
    if ($name === '') {
        $name = 'NIBWP';
    }
    $user_id = get_current_user_id();
    $created = WP_Application_Passwords::create_new_application_password($user_id, ['name' => $name]);
    if (is_wp_error($created)) {
        return;
    }
    nibwp_admin_new_app_password_storage($created[0]); // [0] = plaintext, [1] = stored item
}
add_action('admin_init', 'nibwp_admin_handle_create_app_password');

function nibwp_admin_handle_save_settings(): void
{
    if (!isset($_POST['nibwp_save_settings']) || !check_admin_referer('nibwp_save_settings')) {
        return;
    }
    if (!current_user_can('manage_options')) {
        return;
    }
    update_option('nibwp_abilities_enabled', isset($_POST['nibwp_abilities_enabled']));
    add_settings_error('nibwp', 'nibwp_saved', __('Settings saved.', 'nibwp'), 'success');
}
add_action('admin_init', 'nibwp_admin_handle_save_settings');

function nibwp_admin_handle_revoke_app_pw(): void
{
    if (!isset($_POST['nibwp_revoke_app_pw']) || !check_admin_referer('nibwp_revoke_app_pw')) {
        return;
    }
    if (!current_user_can('manage_options') || !class_exists('WP_Application_Passwords')) {
        return;
    }
    $uuid = sanitize_text_field((string) wp_unslash($_POST['uuid'] ?? ''));
    if ($uuid !== '') {
        WP_Application_Passwords::delete_application_password(get_current_user_id(), $uuid);
    }
}
add_action('admin_init', 'nibwp_admin_handle_revoke_app_pw');

function nibwp_admin_render_dashboard(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }
    $abilities = function_exists('wp_get_abilities') ? array_filter(
        wp_get_abilities(),
        static fn ($a) => (bool) (($a->get_meta()['mcp']['public']) ?? false),
    ) : [];
    $memory = (array) get_option('nibwp_memory_store', []);
    $endpoint = rest_url();
    nibwp_admin_render_shell_open('nibwp');
    ?>
    <div class="nm-page nm-page--dashboard">
        <header class="nm-page-header">
            <h1 class="nm-page-title"><?php esc_html_e('Dashboard', 'nibwp'); ?></h1>
            <p class="nm-page-sub"><?php esc_html_e('WordPress is reachable as a Model Context Protocol server. Connect an AI client to start calling the abilities below.', 'nibwp'); ?></p>
        </header>

        <div class="nm-stat-grid">
            <div class="nm-stat-card"><span class="nm-stat-value"><?php echo (int) count($abilities); ?></span><span class="nm-stat-label"><?php esc_html_e('Abilities exposed', 'nibwp'); ?></span></div>
            <div class="nm-stat-card"><span class="nm-stat-value"><?php echo (int) count($memory); ?></span><span class="nm-stat-label"><?php esc_html_e('Memory entries', 'nibwp'); ?></span></div>
            <div class="nm-stat-card"><span class="nm-stat-value"><?php echo esc_html(NIBWP_VERSION); ?></span><span class="nm-stat-label"><?php esc_html_e('Plugin version', 'nibwp'); ?></span></div>
            <div class="nm-stat-card"><span class="nm-stat-value"><?php echo esc_html(PHP_VERSION); ?></span><span class="nm-stat-label"><?php esc_html_e('PHP', 'nibwp'); ?></span></div>
        </div>

        <div class="nm-card">
            <div class="nm-card__header"><h2><?php esc_html_e('REST endpoint', 'nibwp'); ?></h2></div>
            <div class="nm-card__body">
                <code id="nm-endpoint" class="nm-code-inline"><?php echo esc_html($endpoint); ?></code>
                <button type="button" class="nm-btn nm-btn--ghost nm-copy" data-target="#nm-endpoint"><?php esc_html_e('Copy', 'nibwp'); ?></button>
                <p class="nm-muted" style="margin-top:10px;"><?php esc_html_e('Pair the endpoint with an Application Password on the Connect tab so your AI client can authenticate.', 'nibwp'); ?></p>
            </div>
        </div>
    </div>
    <?php
    nibwp_admin_render_shell_close();
}

function nibwp_admin_render_connect(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }
    $rest_root    = untrailingslashit(rest_url());
    $current_user = wp_get_current_user();
    $username     = $current_user->user_login;
    $enabled      = nibwp_abilities_enabled();
    $new_pw       = nibwp_admin_new_app_password_storage();
    $app_pw_supported = class_exists('WP_Application_Passwords') && wp_is_application_passwords_available();
    $app_pws      = $app_pw_supported ? WP_Application_Passwords::get_user_application_passwords(get_current_user_id()) : [];
    $has_pw       = $app_pws !== [];
    $pw_for_prompt = $new_pw !== null ? $new_pw : 'YOUR_APPLICATION_PASSWORD';
    $datetime_fmt = get_option('date_format') . ' ' . get_option('time_format');

    // Ready-made prompt the user pastes into their AI client.
    $prompt = sprintf(
        "Connect to my WordPress site as an MCP server.\nEndpoint: %s\nAuthentication: HTTP Basic\nUsername: %s\nApplication password: %s\nUse the available abilities to read and manage my site. Ask me before any destructive action.",
        $rest_root,
        $username,
        $pw_for_prompt
    );

    nibwp_admin_render_shell_open('nibwp-wordpress-connect');
    settings_errors('nibwp');
    ?>
    <div class="nm-page nm-page--connect">
        <header class="nm-page-header">
            <h1 class="nm-page-title"><?php esc_html_e('Configuration', 'nibwp'); ?></h1>
            <p class="nm-page-sub"><?php esc_html_e('Connect AI agents to your WordPress site via MCP.', 'nibwp'); ?></p>
        </header>

        <div class="nm-card">
            <div class="nm-card__body">
                <div class="nm-eyebrow"><?php esc_html_e('HOW IT WORKS', 'nibwp'); ?></div>
                <p style="margin-top:0;"><?php esc_html_e('NIBWP gives your AI assistant (Claude, ChatGPT, Cursor…) a secure key to read and manage this site for you. Three quick steps:', 'nibwp'); ?></p>
                <div class="nm-howto">
                    <div class="nm-howto__step"><span class="nm-howto__num">1</span><span><?php esc_html_e('Turn on AI Abilities below.', 'nibwp'); ?></span></div>
                    <div class="nm-howto__step"><span class="nm-howto__num">2</span><span><?php esc_html_e('Create a secure connection key.', 'nibwp'); ?></span></div>
                    <div class="nm-howto__step"><span class="nm-howto__num">3</span><span><?php esc_html_e('Paste the ready-made prompt into your AI — it connects itself.', 'nibwp'); ?></span></div>
                </div>
            </div>
        </div>

        <div class="nm-card">
            <div class="nm-card__header"><h2><span class="nm-step-num">1</span> <?php esc_html_e('Enable AI Abilities', 'nibwp'); ?></h2></div>
            <div class="nm-card__body">
                <form method="post">
                    <?php wp_nonce_field('nibwp_save_settings'); ?>
                    <label class="nm-switch">
                        <input type="checkbox" name="nibwp_abilities_enabled" value="1" <?php checked($enabled); ?> />
                        <span class="nm-switch__track"></span>
                        <strong><?php esc_html_e('Turn on AI Abilities for this site', 'nibwp'); ?></strong>
                    </label>
                    <p class="nm-sec-note">
                        <strong><?php esc_html_e('Security note:', 'nibwp'); ?></strong>
                        <?php esc_html_e('When enabled, AI agents can execute PHP code and perform filesystem operations on this site. Always keep backups.', 'nibwp'); ?>
                    </p>
                    <p class="nm-muted"><?php esc_html_e('Use NIBWP with a capable AI model and set your client to ask for confirmation before every action. Read what the agent is about to do before approving.', 'nibwp'); ?></p>
                    <button type="submit" name="nibwp_save_settings" class="nm-btn nm-btn--primary"><?php esc_html_e('Save Settings', 'nibwp'); ?></button>
                </form>
            </div>
        </div>

        <div class="nm-card">
            <div class="nm-card__header"><h2><span class="nm-step-num">2</span> <?php esc_html_e('Application Password', 'nibwp'); ?></h2></div>
            <div class="nm-card__body">
                <?php if (!$app_pw_supported): ?>
                    <p class="nm-warning"><?php esc_html_e('Application Passwords are disabled in this WordPress installation. Enable them before connecting.', 'nibwp'); ?></p>
                <?php else: ?>
                    <?php if ($new_pw !== null): ?>
                        <p><strong><?php esc_html_e('Copy this password now — it will never be shown again.', 'nibwp'); ?></strong></p>
                        <div class="nm-pw-display">
                            <code id="nm-newpw"><?php echo esc_html($new_pw); ?></code>
                            <button type="button" class="nm-btn nm-btn--primary nm-copy" data-target="#nm-newpw"><?php esc_html_e('Copy', 'nibwp'); ?></button>
                        </div>
                    <?php endif; ?>
                    <p><?php esc_html_e('Generate an application password that your AI client will use to authenticate with WordPress. The password is embedded into the connection text in step 3.', 'nibwp'); ?></p>
                    <form method="post">
                        <?php wp_nonce_field('nibwp_create_app_pw'); ?>
                        <label for="nibwp_app_pw_name" style="display:block;font-weight:600;margin-bottom:6px;"><?php esc_html_e('Name', 'nibwp'); ?></label>
                        <input type="text" id="nibwp_app_pw_name" name="nibwp_app_pw_name" value="" placeholder="<?php esc_attr_e('e.g. Cursor on laptop, Claude Desktop', 'nibwp'); ?>" class="nm-input" style="max-width:340px;width:100%;" />
                        <p class="nm-muted" style="margin-top:6px;"><?php esc_html_e('A label to identify this credential later. Leave blank to use "NIBWP".', 'nibwp'); ?></p>
                        <button type="submit" name="nibwp_create_app_pw" class="nm-btn nm-btn--primary">
                            <?php echo $has_pw ? esc_html__('Generate another application password', 'nibwp') : esc_html__('Generate application password', 'nibwp'); ?>
                        </button>
                    </form>
                    <?php if ($has_pw): ?>
                        <a class="nm-link" href="#nibwp-manage-pw"><?php esc_html_e('I already have an application password', 'nibwp'); ?></a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="nm-card">
            <div class="nm-card__header"><h2><span class="nm-step-num">3</span> <?php esc_html_e('Connect your AI', 'nibwp'); ?></h2></div>
            <div class="nm-card__body">
                <p><?php esc_html_e('Paste this ready-made prompt into Claude, ChatGPT, or Cursor — it will connect itself.', 'nibwp'); ?></p>
                <pre id="nm-prompt" class="nm-code-block"><?php echo esc_html($prompt); ?></pre>
                <button type="button" class="nm-btn nm-btn--primary nm-copy" data-target="#nm-prompt"><?php esc_html_e('Copy prompt', 'nibwp'); ?></button>
                <?php if ($new_pw === null): ?>
                    <p class="nm-muted" style="margin-top:10px;"><?php esc_html_e('Generate a password in step 2 first, or replace YOUR_APPLICATION_PASSWORD with an existing one.', 'nibwp'); ?></p>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($has_pw): ?>
        <div class="nm-card" id="nibwp-manage-pw">
            <div class="nm-card__body">
                <details class="nm-manage" open>
                    <summary>
                        <?php
                        /* translators: %d: number of existing application passwords. */
                        printf(esc_html__('Manage existing application passwords (%d)', 'nibwp'), count($app_pws));
                        ?>
                    </summary>
                    <table class="nm-table">
                        <thead><tr>
                            <th><?php esc_html_e('Name', 'nibwp'); ?></th>
                            <th><?php esc_html_e('Created', 'nibwp'); ?></th>
                            <th><?php esc_html_e('Last used', 'nibwp'); ?></th>
                            <th class="nm-pw-actions"><?php esc_html_e('Actions', 'nibwp'); ?></th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($app_pws as $pw): ?>
                            <tr>
                                <td><strong><?php echo esc_html($pw['name']); ?></strong></td>
                                <td><?php echo esc_html(empty($pw['created']) ? '—' : wp_date($datetime_fmt, (int) $pw['created'])); ?></td>
                                <td><?php echo esc_html(empty($pw['last_used']) ? __('Never', 'nibwp') : wp_date($datetime_fmt, (int) $pw['last_used'])); ?></td>
                                <td class="nm-pw-actions">
                                    <form method="post" onsubmit="return confirm('<?php echo esc_js(__('Revoke this application password? Any client using it will stop working.', 'nibwp')); ?>');">
                                        <?php wp_nonce_field('nibwp_revoke_app_pw'); ?>
                                        <input type="hidden" name="uuid" value="<?php echo esc_attr($pw['uuid']); ?>" />
                                        <button type="submit" name="nibwp_revoke_app_pw" class="nm-btn nm-revoke"><?php esc_html_e('Revoke', 'nibwp'); ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </details>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php
    nibwp_admin_render_shell_close();
}

function nibwp_admin_render_abilities(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }
    $abilities = function_exists('wp_get_abilities') ? array_filter(
        wp_get_abilities(),
        static fn ($a) => (bool) (($a->get_meta()['mcp']['public']) ?? false),
    ) : [];
    nibwp_admin_render_shell_open('nibwp-wordpress-abilities');
    ?>
    <div class="nm-page nm-page--abilities">
        <header class="nm-page-header">
            <h1 class="nm-page-title"><?php esc_html_e('AI Abilities', 'nibwp'); ?></h1>
            <p class="nm-page-sub"><?php esc_html_e('Every ability listed here is callable from an authenticated MCP client. Each requires the manage_options capability by default.', 'nibwp'); ?></p>
        </header>
        <div class="nm-card">
            <div class="nm-card__header"><h2><?php
                /* translators: %d: number of registered abilities. */
                printf(esc_html__('%d abilities', 'nibwp'), (int) count($abilities));
            ?></h2></div>
            <div class="nm-card__body">
                <?php if ($abilities === []): ?>
                    <p class="nm-muted"><?php esc_html_e('Nothing registered yet.', 'nibwp'); ?></p>
                <?php else: ?>
                    <table class="nm-table">
                        <thead><tr><th><?php esc_html_e('Name', 'nibwp'); ?></th><th><?php esc_html_e('Description', 'nibwp'); ?></th></tr></thead>
                        <tbody>
                        <?php foreach ($abilities as $a): ?>
                            <tr>
                                <td><code><?php echo esc_html($a->get_name()); ?></code></td>
                                <td><?php echo esc_html(wp_trim_words($a->get_description(), 32)); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php
    nibwp_admin_render_shell_close();
}

function nibwp_admin_render_memory(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }
    if (isset($_POST['nibwp_memory_clear']) && check_admin_referer('nibwp_memory_clear')) {
        delete_option('nibwp_memory_store');
    }
    if (isset($_POST['nibwp_memory_delete_key'], $_POST['nibwp_memory_key']) && check_admin_referer('nibwp_memory_action')) {
        $store = (array) get_option('nibwp_memory_store', []);
        $key = sanitize_text_field((string) wp_unslash($_POST['nibwp_memory_key']));
        if (isset($store[$key])) {
            unset($store[$key]);
            update_option('nibwp_memory_store', $store, false);
        }
    }
    $memory = (array) get_option('nibwp_memory_store', []);

    nibwp_admin_render_shell_open('nibwp-wordpress-memory');
    ?>
    <div class="nm-page nm-page--memory">
        <header class="nm-page-header">
            <h1 class="nm-page-title"><?php esc_html_e('Memory', 'nibwp'); ?></h1>
            <p class="nm-page-sub"><?php esc_html_e('Key/value entries written by AI clients. Stored as a single non-autoloaded WordPress option.', 'nibwp'); ?></p>
        </header>
        <div class="nm-card">
            <div class="nm-card__header"><h2><?php
                /* translators: %d: number of stored memory entries. */
                printf(esc_html__('%d entries', 'nibwp'), (int) count($memory));
            ?></h2></div>
            <div class="nm-card__body">
                <?php if ($memory === []): ?>
                    <p class="nm-muted"><?php esc_html_e('Empty — connect an AI client and let it save context.', 'nibwp'); ?></p>
                <?php else: ?>
                    <table class="nm-table">
                        <thead><tr><th><?php esc_html_e('Key', 'nibwp'); ?></th><th><?php esc_html_e('Value (preview)', 'nibwp'); ?></th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($memory as $key => $entry): ?>
                            <?php
                            $value = is_array($entry) ? ($entry['value'] ?? $entry) : $entry;
                            $preview = is_scalar($value) ? (string) $value : wp_json_encode($value);
                            ?>
                            <tr>
                                <td><code><?php echo esc_html((string) $key); ?></code></td>
                                <td><?php echo esc_html(wp_trim_words((string) $preview, 22)); ?></td>
                                <td>
                                    <form method="post" style="display:inline;">
                                        <?php wp_nonce_field('nibwp_memory_action'); ?>
                                        <input type="hidden" name="nibwp_memory_key" value="<?php echo esc_attr((string) $key); ?>" />
                                        <button type="submit" name="nibwp_memory_delete_key" class="nm-btn nm-btn--ghost"><?php esc_html_e('Delete', 'nibwp'); ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <form method="post" style="margin-top:14px;">
                        <?php wp_nonce_field('nibwp_memory_clear'); ?>
                        <button type="submit" name="nibwp_memory_clear" class="nm-btn nm-btn--ghost" onclick="return confirm('<?php echo esc_js(__('Clear all memory entries?', 'nibwp')); ?>');">
                            <?php esc_html_e('Clear all', 'nibwp'); ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php
    nibwp_admin_render_shell_close();
}

function nibwp_admin_render_howto(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }
    nibwp_admin_render_shell_open('nibwp-wordpress-how-to');
    ?>
    <div class="nm-page nm-page--how-to">
        <header class="nm-page-header">
            <h1 class="nm-page-title"><?php esc_html_e('How-To', 'nibwp'); ?></h1>
            <p class="nm-page-sub"><?php esc_html_e('Short reference: what this plugin does, how to extend it, how to lock it down.', 'nibwp'); ?></p>
        </header>
        <div class="nm-card">
            <div class="nm-card__header"><h2><?php esc_html_e('Register your own ability', 'nibwp'); ?></h2></div>
            <div class="nm-card__body">
                <pre class="nm-code-block">add_action('wp_abilities_api_init', function () {
    wp_register_ability('myplugin/say-hello', [
        'label'               => 'Say hello',
        'description'         => 'Returns a friendly greeting.',
        'input_schema'        => [
            'type' => 'object',
            'properties' => ['name' => ['type' => 'string']],
        ],
        'execute_callback'    => function (\$input) {
            return ['message' => 'Hello, ' . (\$input['name'] ?? 'world') . '!'];
        },
        'permission_callback' => 'nibwp_permission_callback',
        'meta' => ['mcp' => ['public' => true, 'type' => 'tool']],
    ]);
});</pre>
            </div>
        </div>
        <div class="nm-card">
            <div class="nm-card__header"><h2><?php esc_html_e('Tighten the permission gate', 'nibwp'); ?></h2></div>
            <div class="nm-card__body">
                <pre class="nm-code-block">add_filter('nibwp_permission_callback', function (\$allowed) {
    return \$allowed && wp_get_current_user()->user_login === 'admin';
});</pre>
            </div>
        </div>
        <div class="nm-card">
            <div class="nm-card__header"><h2><?php esc_html_e('Disable a specific ability', 'nibwp'); ?></h2></div>
            <div class="nm-card__body">
                <pre class="nm-code-block">add_action('wp_abilities_api_init', function () {
    wp_unregister_ability('nibwp/wp-create-post');
}, 100);</pre>
            </div>
        </div>
        <div class="nm-card">
            <div class="nm-card__header"><h2><?php esc_html_e('Privacy', 'nibwp'); ?></h2></div>
            <div class="nm-card__body">
                <p><?php esc_html_e('No external network calls. Your content stays on your site. The MCP endpoint is served from your own WordPress install.', 'nibwp'); ?></p>
            </div>
        </div>
    </div>
    <?php
    nibwp_admin_render_shell_close();
}
