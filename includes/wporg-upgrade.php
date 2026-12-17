<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit();
}

/**
 * WordPress.org build only — injected by build/build-wporg.sh in place of
 * includes/skills-page.php and the license UI.
 *
 * The directory copy carries no license client and nothing that unlocks with
 * payment, so these screens only describe what the paid add-ons do and link
 * to nibwp.com. Free skills keep their on/off switch.
 */

function nibwp_handle_skill_actions(): void
{
    if (!current_user_can('manage_options') || !isset($_POST['nibwp_toggle_skill'])) {
        return;
    }
    check_admin_referer('nibwp_skill_toggle');
    $id = isset($_POST['skill_id']) ? sanitize_key(wp_unslash($_POST['skill_id'])) : '';
    $skill = $id !== '' ? nibwp_skill_get($id) : null;
    if ($skill !== null && empty($skill['premium'])) {
        nibwp_skill_set_enabled($id, !empty($_POST['skill_state']));
    }
    wp_safe_redirect(admin_url('admin.php?page=nibwp-skills'));
    exit;
}

function nibwp_render_skills_page(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }
    nibwp_render_admin_header();
    ?>
    <div class="wrap nibwp-wrap">
        <div class="nibwp-page-header">
            <div>
                <h1><?php esc_html_e('Skills', 'nibwp'); ?></h1>
                <p class="nibwp-subtitle"><?php esc_html_e('Skills teach your AI assistant how to build with a specific tool. Free skills are included; add-on skills are available from nibwp.com.', 'nibwp'); ?></p>
            </div>
        </div>
        <?php if (function_exists('nibwp_offer_hero')) { nibwp_offer_hero(); } ?>
        <div class="nw-skill-grid">
            <?php foreach (nibwp_skills_discover() as $skill):
                $id         = (string) $skill['id'];
                $is_premium = !empty($skill['premium']);
                $enabled    = !$is_premium && nibwp_skill_is_enabled($id);
                ?>
                <div class="nw-skill-card <?php echo $is_premium ? 'is-premium is-locked' : ($enabled ? 'is-active' : 'is-unlocked'); ?>"<?php if ($is_premium): ?> data-nibwp-offer="<?php echo esc_attr((string) ($skill['name'] ?? $id)); ?>"<?php endif; ?>>
                    <?php if ($is_premium): ?>
                        <div class="nw-skill-card__premium-tag"><?php esc_html_e('PRO', 'nibwp'); ?></div>
                    <?php endif; ?>
                    <div class="nw-skill-card__head">
                        <div class="nw-skill-card__title">
                            <strong><?php echo esc_html((string) ($skill['name'] ?? $id)); ?></strong>
                            <?php // Manifest text stays English in data; translated as it prints. ?>
                            <span><?php echo esc_html(nibwp_i18n_data((string) ($skill['tagline'] ?? ''))); ?></span>
                        </div>
                    </div>
                    <?php if (!empty($skill['features'])): ?>
                        <ul class="nw-skill-card__features">
                            <?php foreach ((array) $skill['features'] as $feature): ?>
                                <li><?php echo esc_html(nibwp_i18n_data((string) $feature)); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <div class="nw-skill-card__foot">
                        <div class="nw-skill-card__action">
                            <?php if ($is_premium): ?>
                                <?php echo function_exists('nibwp_offer_link') ? nibwp_offer_link((string) ($skill['name'] ?? $id)) : ''; ?>
                            <?php else: ?>
                                <form method="post" style="margin:0;">
                                    <?php wp_nonce_field('nibwp_skill_toggle'); ?>
                                    <input type="hidden" name="skill_id" value="<?php echo esc_attr($id); ?>">
                                    <input type="hidden" name="skill_state" value="<?php echo $enabled ? '0' : '1'; ?>">
                                    <button type="submit" name="nibwp_toggle_skill" class="nw-toggle-pill <?php echo $enabled ? 'is-on' : ''; ?>" aria-label="<?php esc_attr_e('Toggle skill', 'nibwp'); ?>">
                                        <span></span>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
}

function nibwp_render_upgrade_page(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }
    nibwp_render_admin_header();
    ?>
    <div class="wrap nibwp-wrap">
        <div class="nibwp-page-header">
            <div>
                <h1><?php esc_html_e('NibWP Pro', 'nibwp'); ?></h1>
                <p class="nibwp-subtitle"><?php esc_html_e('This plugin is complete on its own. NibWP Pro is a separate plugin from nibwp.com that adds every integration, every Pro skill, Workflows and Agent View.', 'nibwp'); ?></p>
            </div>
        </div>
        <?php nibwp_render_pricing_grid(); ?>
    </div>
    <?php
}

// Same slug the License page used, so every existing link lands here.
add_action('admin_menu', static function (): void {
    add_submenu_page(
        'nibwp-dashboard',
        __('NibWP Pro', 'nibwp'),
        __('Upgrade', 'nibwp'),
        'manage_options',
        'nibwp-license',
        'nibwp_render_upgrade_page',
    );
}, 20);
