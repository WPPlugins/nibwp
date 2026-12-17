<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit();
}

/**
 * Memory admin page: view, add, edit, tag, import, export and remove the
 * memories AI agents keep between sessions.
 */

const NIBWP_MEMORY_ADMIN_MAX = 100;

/**
 * Get all memory entries (standalone helper for admin page).
 */
function nibwp_admin_memory_get_all(): array
{
    if (function_exists('nibwp_memory_get_all')) {
        return nibwp_memory_get_all();
    }
    $data = get_option('nibwp_memory_store', []);
    return is_array($data) ? $data : [];
}

/**
 * Save all memory entries (standalone helper for admin page).
 */
function nibwp_admin_memory_save_all(array $memories): void
{
    if (function_exists('nibwp_memory_save_all')) {
        nibwp_memory_save_all($memories);
        return;
    }
    update_option('nibwp_memory_store', $memories, false);
}

function nibwp_admin_memory_index(array $memories, string $key): ?int
{
    foreach ($memories as $i => $m) {
        if (($m['key'] ?? null) === $key) {
            return (int) $i;
        }
    }
    return null;
}

/**
 * Tags from a comma-separated string or a list, trimmed, de-duplicated and
 * cut to 50 characters, the same rules the memory tools apply.
 */
function nibwp_admin_memory_parse_tags(mixed $raw): array
{
    if (is_string($raw)) {
        $raw = explode(',', $raw);
    }
    if (!is_array($raw)) {
        return [];
    }
    $tags = [];
    foreach ($raw as $t) {
        if (!is_scalar($t)) {
            continue;
        }
        $t = mb_substr(trim(sanitize_text_field((string) $t)), 0, 50);
        if ($t !== '' && !in_array($t, $tags, true)) {
            $tags[] = $t;
        }
    }
    return $tags;
}

/**
 * Returns a translated error, or null when the entry is valid.
 */
function nibwp_admin_memory_validate(string $key, string $value): ?string
{
    if ($key === '' || strlen($key) > 100) {
        return __('Key must be 1 to 100 characters.', 'nibwp');
    }
    if (trim($value) === '' || strlen($value) > 10000) {
        return __('Value must be 1 to 10,000 characters.', 'nibwp');
    }
    return null;
}

function nibwp_admin_memory_url(array $args = []): string
{
    return add_query_arg($args, admin_url('admin.php?page=nibwp-memory'));
}

function nibwp_admin_memory_redirect(array $args): void
{
    wp_safe_redirect(nibwp_admin_memory_url($args));
    exit();
}

/**
 * Single delete and Clear all arrive as links (GET + nonce) from the confirm dialog.
 */
function nibwp_handle_memory_actions(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $action = $_GET['nibwp_memory_action'] ?? null;
    if (!is_string($action)) {
        return;
    }

    if ($action === 'delete' && isset($_GET['memory_key'])) {
        $key = (string) wp_unslash($_GET['memory_key']);
        check_admin_referer('nibwp_delete_memory_' . $key);
        $memories = nibwp_admin_memory_get_all();
        $memories = array_values(array_filter($memories, static fn($m) => ($m['key'] ?? '') !== $key));
        nibwp_admin_memory_save_all($memories);
        nibwp_admin_memory_redirect(['nibwp_result' => 'deleted']);
    }

    if ($action === 'clear_all') {
        check_admin_referer('nibwp_clear_all_memory');
        nibwp_admin_memory_save_all([]);
        nibwp_admin_memory_redirect(['nibwp_result' => 'cleared']);
    }
}

add_action('admin_post_nibwp_memory_save', 'nibwp_handle_memory_save');
add_action('admin_post_nibwp_memory_bulk_delete', 'nibwp_handle_memory_bulk_delete');
add_action('admin_post_nibwp_memory_export', 'nibwp_handle_memory_export');
add_action('admin_post_nibwp_memory_import', 'nibwp_handle_memory_import');

/**
 * Add a memory, or edit one (renaming it when the key changed).
 */
function nibwp_handle_memory_save(): void
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have permission to do this.', 'nibwp'), '', ['response' => 403]);
    }
    check_admin_referer('nibwp_memory_save');

    $original = trim((string) wp_unslash($_POST['original_key'] ?? ''));
    $key = trim(sanitize_text_field((string) wp_unslash($_POST['memory_key'] ?? '')));
    $value = str_replace("\r\n", "\n", (string) wp_unslash($_POST['memory_value'] ?? ''));
    $tags_raw = (string) wp_unslash($_POST['memory_tags'] ?? '');
    $tags = nibwp_admin_memory_parse_tags($tags_raw);

    $memories = nibwp_admin_memory_get_all();
    $at = $original !== '' ? nibwp_admin_memory_index($memories, $original) : null;
    $clash = nibwp_admin_memory_index($memories, $key);

    $error = nibwp_admin_memory_validate($key, $value);
    if ($error === null && $clash !== null && $clash !== $at) {
        $error = __('A memory with this key already exists.', 'nibwp');
    }
    if ($error === null && $at === null && count($memories) >= NIBWP_MEMORY_ADMIN_MAX) {
        $error = __('Memory is full (100 entries). Delete some before adding more.', 'nibwp');
    }

    if ($error !== null) {
        set_transient('nibwp_memory_draft_' . get_current_user_id(), [
            'error' => $error,
            'original_key' => $original,
            'key' => $key,
            'value' => $value,
            'tags' => $tags_raw,
        ], 10 * MINUTE_IN_SECONDS);
        nibwp_admin_memory_redirect(['nibwp_result' => 'draft']);
    }

    $now = gmdate('c');
    if ($at === null) {
        $memories[] = ['key' => $key, 'value' => $value, 'tags' => $tags, 'created_at' => $now, 'updated_at' => $now];
    } else {
        $memories[$at] = array_merge($memories[$at], ['key' => $key, 'value' => $value, 'tags' => $tags, 'updated_at' => $now]);
    }
    nibwp_admin_memory_save_all(array_values($memories));
    nibwp_admin_memory_redirect(['nibwp_result' => 'saved']);
}

function nibwp_handle_memory_bulk_delete(): void
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have permission to do this.', 'nibwp'), '', ['response' => 403]);
    }
    check_admin_referer('nibwp_memory_bulk_delete');

    $keys = array_filter((array) wp_unslash($_POST['keys'] ?? []), 'is_string');
    $memories = nibwp_admin_memory_get_all();
    $kept = array_values(array_filter($memories, static fn($m) => !in_array((string) ($m['key'] ?? ''), $keys, true)));
    nibwp_admin_memory_save_all($kept);
    nibwp_admin_memory_redirect(['nibwp_result' => 'bulk_deleted', 'count' => count($memories) - count($kept)]);
}

function nibwp_handle_memory_export(): void
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have permission to do this.', 'nibwp'), '', ['response' => 403]);
    }
    check_admin_referer('nibwp_memory_export');

    nocache_headers();
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="nibwp-memory-' . gmdate('Y-m-d') . '.json"');
    echo wp_json_encode([
        'format' => 'nibwp-memory',
        'version' => 1,
        'exported_at' => gmdate('c'),
        'memories' => nibwp_admin_memory_get_all(),
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit();
}

/**
 * Merge a NibWP memory export (or a bare list of entries) into the store.
 * Same key: updated. New key: added while there is room. Invalid or no room: skipped.
 */
function nibwp_admin_memory_import_entries(array $memories, array $entries): array
{
    $counts = ['added' => 0, 'updated' => 0, 'skipped' => 0];
    $now = gmdate('c');
    foreach ($entries as $e) {
        if (!is_array($e) || !is_scalar($e['key'] ?? null) || !is_scalar($e['value'] ?? null)) {
            $counts['skipped']++;
            continue;
        }
        $key = trim(sanitize_text_field((string) $e['key']));
        $value = str_replace("\r\n", "\n", (string) $e['value']);
        if (nibwp_admin_memory_validate($key, $value) !== null) {
            $counts['skipped']++;
            continue;
        }
        $tags = nibwp_admin_memory_parse_tags($e['tags'] ?? []);
        $at = nibwp_admin_memory_index($memories, $key);
        if ($at !== null) {
            $memories[$at] = array_merge($memories[$at], ['value' => $value, 'tags' => $tags, 'updated_at' => $now]);
            $counts['updated']++;
        } elseif (count($memories) < NIBWP_MEMORY_ADMIN_MAX) {
            $created = is_string($e['created_at'] ?? null) && strtotime($e['created_at']) !== false ? $e['created_at'] : $now;
            $memories[] = ['key' => $key, 'value' => $value, 'tags' => $tags, 'created_at' => $created, 'updated_at' => $now];
            $counts['added']++;
        } else {
            $counts['skipped']++;
        }
    }
    return [$memories, $counts];
}

function nibwp_handle_memory_import(): void
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have permission to do this.', 'nibwp'), '', ['response' => 403]);
    }
    check_admin_referer('nibwp_memory_import');

    $file = $_FILES['memory_file'] ?? null;
    $ok = is_array($file)
        && ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK
        && (int) ($file['size'] ?? 0) <= 2 * MB_IN_BYTES
        && is_uploaded_file((string) $file['tmp_name']);
    $data = $ok ? json_decode((string) file_get_contents((string) $file['tmp_name']), true) : null;
    if (is_array($data) && isset($data['memories']) && is_array($data['memories'])) {
        $data = $data['memories'];
    }
    if (!is_array($data) || !array_is_list($data)) {
        nibwp_admin_memory_redirect(['nibwp_result' => 'import_failed']);
    }

    [$memories, $counts] = nibwp_admin_memory_import_entries(nibwp_admin_memory_get_all(), $data);
    nibwp_admin_memory_save_all($memories);
    nibwp_admin_memory_redirect(['nibwp_result' => 'imported'] + $counts);
}

/**
 * Render the Memory admin page.
 */
function nibwp_render_memory_page(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $memories = nibwp_admin_memory_get_all();
    usort($memories, static fn($a, $b) => strcmp((string) ($b['updated_at'] ?? ''), (string) ($a['updated_at'] ?? '')));
    $total = count($memories);
    $full = $total >= NIBWP_MEMORY_ADMIN_MAX;
    $dt_format = nibwp_get_datetime_format('Y-m-d H:i');

    $draft_key = 'nibwp_memory_draft_' . get_current_user_id();
    $draft = get_transient($draft_key);
    if (is_array($draft)) {
        delete_transient($draft_key);
    } else {
        $draft = null;
    }

    $tag_counts = [];
    $last = 0;
    foreach ($memories as $m) {
        foreach ((array) ($m['tags'] ?? []) as $t) {
            $tag_counts[(string) $t] = ($tag_counts[(string) $t] ?? 0) + 1;
        }
        $last = max($last, (int) strtotime((string) ($m['updated_at'] ?? '')));
    }
    arsort($tag_counts);

    $result = sanitize_key((string) ($_GET['nibwp_result'] ?? ''));
    $n = static fn(string $k): int => absint($_GET[$k] ?? 0);
    $notice = match ($result) {
        'saved' => __('Memory saved.', 'nibwp'),
        'deleted' => __('Memory entry deleted.', 'nibwp'),
        'cleared' => __('All memories cleared.', 'nibwp'),
        /* translators: %d: number of memories deleted */
        'bulk_deleted' => sprintf(_n('%d memory deleted.', '%d memories deleted.', $n('count'), 'nibwp'), $n('count')),
        /* translators: 1: memories added, 2: memories updated, 3: entries skipped */
        'imported' => sprintf(__('Import done: %1$d added, %2$d updated, %3$d skipped.', 'nibwp'), $n('added'), $n('updated'), $n('skipped')),
        default => null,
    };
    $notice_error = match (true) {
        $draft !== null => (string) ($draft['error'] ?? ''),
        $result === 'import_failed' => __('That file could not be read. Choose a JSON file exported from NibWP (2 MB at most).', 'nibwp'),
        default => null,
    };

    $icon_edit = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4z"/></svg>';
    $icon_trash = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/></svg>';
    $icon_plus = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>';

    nibwp_render_admin_header();
    ?>
    <div class="wrap nibwp-wrap nw-mem">
        <div class="nibwp-page-header">
            <div>
                <h1><?php esc_html_e('AI Memory', 'nibwp'); ?></h1>
                <p class="nibwp-subtitle"><?php esc_html_e('What AI agents remember about this site between sessions. Add, edit, tag or remove anything here.', 'nibwp'); ?></p>
            </div>
            <div class="nibwp-page-actions">
                <button type="button" class="nibwp-btn-ghost" data-nw-mem-toggle="import" aria-expanded="false" aria-controls="nw-mem-import"><?php esc_html_e('Import', 'nibwp'); ?></button>
                <?php if ($total > 0): ?>
                    <a class="nibwp-btn-ghost" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=nibwp_memory_export'), 'nibwp_memory_export')); ?>"><?php esc_html_e('Export', 'nibwp'); ?></a>
                    <a href="#" class="button nibwp-btn-danger nw-confirm-delete"
                       data-name="<?php esc_attr_e('all memories', 'nibwp'); ?>"
                       data-url="<?php echo esc_url(wp_nonce_url(nibwp_admin_memory_url(['nibwp_memory_action' => 'clear_all']), 'nibwp_clear_all_memory')); ?>"
                    ><?php esc_html_e('Clear All', 'nibwp'); ?></a>
                <?php endif; ?>
                <button type="button" class="nibwp-btn-primary" data-nw-mem-add <?php disabled($full); ?>><?php echo $icon_plus; ?><?php esc_html_e('Add memory', 'nibwp'); ?></button>
            </div>
        </div>

        <?php if ($notice !== null): ?>
            <div class="notice notice-success is-dismissible"><p><?php echo esc_html($notice); ?></p></div>
        <?php endif; ?>
        <?php if ($notice_error): ?>
            <div class="notice notice-error is-dismissible"><p><?php echo esc_html($notice_error); ?></p></div>
        <?php endif; ?>

        <form id="nw-mem-import" class="nw-mem-panel nw-mem-import" method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" hidden>
            <input type="hidden" name="action" value="nibwp_memory_import" />
            <?php wp_nonce_field('nibwp_memory_import'); ?>
            <input type="file" name="memory_file" accept=".json,application/json" required aria-label="<?php esc_attr_e('Memory file (JSON)', 'nibwp'); ?>" />
            <button type="submit" class="nibwp-btn-primary"><?php esc_html_e('Import', 'nibwp'); ?></button>
            <p class="nw-mem-hint"><?php esc_html_e('Choose a JSON file exported from NibWP. Memories with the same key are updated.', 'nibwp'); ?></p>
        </form>

        <div class="nw-mem-stats">
            <div class="nibwp-stat-card">
                <div class="label"><?php esc_html_e('Memories', 'nibwp'); ?></div>
                <div class="value"><?php echo esc_html((string) $total); ?><span class="nw-mem-of"> / <?php echo esc_html((string) NIBWP_MEMORY_ADMIN_MAX); ?></span></div>
                <div class="nw-mem-meter<?php echo $total >= 80 ? ' is-high' : ''; ?>" aria-hidden="true"><span style="width:<?php echo esc_attr((string) min(100, $total)); ?>%"></span></div>
                <div class="sub"><?php
                    $left = NIBWP_MEMORY_ADMIN_MAX - $total;
                    echo esc_html($full
                        ? __('Full. Delete some before adding more.', 'nibwp')
                        /* translators: %d: free memory slots */
                        : sprintf(_n('%d slot left', '%d slots left', $left, 'nibwp'), $left));
                ?></div>
            </div>
            <div class="nibwp-stat-card">
                <div class="label"><?php esc_html_e('Tags', 'nibwp'); ?></div>
                <div class="value"><?php echo esc_html((string) count($tag_counts)); ?></div>
                <div class="sub"><?php echo $tag_counts === []
                    ? esc_html__('No tags yet', 'nibwp')
                    /* translators: %s: the most used tag */
                    : esc_html(sprintf(__('Most used: %s', 'nibwp'), (string) array_key_first($tag_counts))); ?></div>
            </div>
            <div class="nibwp-stat-card">
                <div class="label"><?php esc_html_e('Last updated', 'nibwp'); ?></div>
                <div class="value nw-mem-when"><?php echo $last > 0 ? esc_html(wp_date((string) get_option('date_format', 'Y-m-d'), $last)) : esc_html__('Never', 'nibwp'); ?></div>
                <?php if ($last > 0): ?>
                    <div class="sub"><?php
                        /* translators: %s: time since, like "5 mins" */
                        echo esc_html(sprintf(__('%s ago', 'nibwp'), human_time_diff($last)));
                    ?></div>
                <?php endif; ?>
            </div>
        </div>

        <form id="nw-mem-editor" class="nw-mem-panel nw-mem-editor" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"<?php echo $draft === null ? ' hidden' : ''; ?>
              data-title-add="<?php esc_attr_e('Add memory', 'nibwp'); ?>" data-title-edit="<?php esc_attr_e('Edit memory', 'nibwp'); ?>">
            <input type="hidden" name="action" value="nibwp_memory_save" />
            <?php wp_nonce_field('nibwp_memory_save'); ?>
            <input type="hidden" name="original_key" value="<?php echo esc_attr((string) ($draft['original_key'] ?? '')); ?>" />
            <h2 class="nw-mem-editor__title"><?php echo esc_html(($draft['original_key'] ?? '') !== '' ? __('Edit memory', 'nibwp') : __('Add memory', 'nibwp')); ?></h2>
            <div class="nw-mem-editor__row">
                <label class="nw-mem-field">
                    <span><?php esc_html_e('Key', 'nibwp'); ?></span>
                    <input type="text" name="memory_key" maxlength="100" required value="<?php echo esc_attr((string) ($draft['key'] ?? '')); ?>" placeholder="brand-colors" />
                    <small><?php esc_html_e('The short name agents look it up by.', 'nibwp'); ?></small>
                </label>
                <label class="nw-mem-field">
                    <span><?php esc_html_e('Tags', 'nibwp'); ?></span>
                    <input type="text" name="memory_tags" value="<?php echo esc_attr((string) ($draft['tags'] ?? '')); ?>" placeholder="design, colors" />
                    <small><?php esc_html_e('Comma-separated.', 'nibwp'); ?></small>
                </label>
            </div>
            <label class="nw-mem-field">
                <span><?php esc_html_e('Value', 'nibwp'); ?></span>
                <textarea name="memory_value" rows="6" maxlength="10000" required><?php echo esc_textarea((string) ($draft['value'] ?? '')); ?></textarea>
                <small class="nw-mem-count"><span>0</span> / 10000</small>
            </label>
            <div class="nw-mem-editor__actions">
                <button type="submit" class="nibwp-btn-primary"><?php esc_html_e('Save', 'nibwp'); ?></button>
                <button type="button" class="nibwp-btn-ghost" data-nw-mem-cancel><?php esc_html_e('Cancel', 'nibwp'); ?></button>
            </div>
        </form>

        <?php if ($total === 0): ?>
            <div class="nibwp-empty-state">
                <h3><?php esc_html_e('No memories yet.', 'nibwp'); ?></h3>
                <p><?php esc_html_e('AI agents will store project context here automatically during sessions.', 'nibwp'); ?></p>
            </div>
        <?php else: ?>
            <div class="nw-mem-toolbar">
                <input type="search" class="nibwp-search-input" data-nw-mem-search placeholder="<?php esc_attr_e('Search memories...', 'nibwp'); ?>" aria-label="<?php esc_attr_e('Search memories...', 'nibwp'); ?>" />
                <label class="nw-mem-sort">
                    <span><?php esc_html_e('Sort', 'nibwp'); ?></span>
                    <select data-nw-mem-sort>
                        <option value="new"><?php esc_html_e('Newest first', 'nibwp'); ?></option>
                        <option value="old"><?php esc_html_e('Oldest first', 'nibwp'); ?></option>
                        <option value="name"><?php esc_html_e('Name (A–Z)', 'nibwp'); ?></option>
                    </select>
                </label>
            </div>
            <?php if ($tag_counts !== []): ?>
                <div class="nw-mem-chips" role="group" aria-label="<?php esc_attr_e('Tags', 'nibwp'); ?>">
                    <button type="button" class="nw-mem-chip" data-tag="" aria-pressed="true"><?php esc_html_e('All', 'nibwp'); ?></button>
                    <?php foreach ($tag_counts as $tag => $count): ?>
                        <button type="button" class="nw-mem-chip" data-tag="<?php echo esc_attr((string) $tag); ?>" aria-pressed="false"><?php echo esc_html((string) $tag); ?> <span><?php echo esc_html((string) $count); ?></span></button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form id="nw-mem-list" class="nw-mem-list" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="nibwp_memory_bulk_delete" />
                <?php wp_nonce_field('nibwp_memory_bulk_delete'); ?>
                <div class="nw-mem-bulk">
                    <label><input type="checkbox" data-nw-mem-all /> <?php esc_html_e('Select all', 'nibwp'); ?></label>
                    <button type="button" class="button nibwp-btn-danger" data-nw-mem-bulk disabled><?php esc_html_e('Delete selected', 'nibwp'); ?></button>
                </div>
                <ul class="nw-mem-rows">
                    <?php foreach ($memories as $m):
                        $key = (string) ($m['key'] ?? '');
                        $tags = array_values(array_map('strval', (array) ($m['tags'] ?? [])));
                        $ts = (int) strtotime((string) ($m['updated_at'] ?? ''));
                        $delete_url = wp_nonce_url(
                            nibwp_admin_memory_url(['nibwp_memory_action' => 'delete', 'memory_key' => rawurlencode($key)]),
                            'nibwp_delete_memory_' . $key,
                        );
                        ?>
                        <li class="nw-mem-row" data-key="<?php echo esc_attr($key); ?>" data-tags="<?php echo esc_attr((string) wp_json_encode($tags)); ?>" data-updated="<?php echo esc_attr((string) $ts); ?>">
                            <input type="checkbox" name="keys[]" value="<?php echo esc_attr($key); ?>" aria-label="<?php echo esc_attr(sprintf(
                                /* translators: %s: memory key */
                                __('Select %s', 'nibwp'), $key)); ?>" />
                            <div class="nw-mem-main">
                                <div class="nw-mem-head">
                                    <code class="nibwp-memory-key"><?php echo esc_html($key); ?></code>
                                    <?php foreach ($tags as $tag): ?>
                                        <span class="nibwp-tag"><?php echo esc_html($tag); ?></span>
                                    <?php endforeach; ?>
                                    <span class="nw-mem-date"><?php echo $ts > 0 ? esc_html(wp_date($dt_format, $ts)) : ''; ?></span>
                                </div>
                                <div class="nw-mem-value"><?php echo esc_html((string) ($m['value'] ?? '')); ?></div>
                                <button type="button" class="nw-mem-more" data-more="<?php esc_attr_e('Show more', 'nibwp'); ?>" data-less="<?php esc_attr_e('Show less', 'nibwp'); ?>" hidden><?php esc_html_e('Show more', 'nibwp'); ?></button>
                            </div>
                            <div class="nw-mem-actions">
                                <button type="button" class="nw-mem-icon" data-nw-mem-edit title="<?php esc_attr_e('Edit', 'nibwp'); ?>" aria-label="<?php echo esc_attr(sprintf(
                                    /* translators: %s: memory key */
                                    __('Edit %s', 'nibwp'), $key)); ?>"><?php echo $icon_edit; ?></button>
                                <a href="#" class="nw-mem-icon is-danger nw-confirm-delete" title="<?php esc_attr_e('Delete', 'nibwp'); ?>" aria-label="<?php echo esc_attr(sprintf(
                                    /* translators: %s: memory key */
                                    __('Delete %s', 'nibwp'), $key)); ?>" data-name="<?php echo esc_attr($key); ?>" data-url="<?php echo esc_url($delete_url); ?>"><?php echo $icon_trash; ?></a>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <p class="nw-mem-none" hidden><?php esc_html_e('No memories match your search.', 'nibwp'); ?></p>
            </form>
        <?php endif; ?>
    </div>
    <script>
    (function(){
        var root=document.querySelector('.nw-mem'); if(!root) return;
        var editor=document.getElementById('nw-mem-editor'), imp=document.getElementById('nw-mem-import');
        var list=document.getElementById('nw-mem-list');
        var bulkMsg=<?php echo wp_json_encode([
            'text' => __('The selected memories will be permanently deleted. This cannot be undone.', 'nibwp'),
            'ok' => __('Delete selected', 'nibwp'),
        ]); ?>;
        var f=editor.elements, count=editor.querySelector('.nw-mem-count span');
        function counted(){ count.textContent=f.memory_value.value.length; }
        f.memory_value.addEventListener('input', counted); counted();
        function openEditor(row){
            editor.hidden=false;
            editor.querySelector('.nw-mem-editor__title').textContent=editor.getAttribute(row?'data-title-edit':'data-title-add');
            f.original_key.value=row?row.getAttribute('data-key'):'';
            f.memory_key.value=row?row.getAttribute('data-key'):'';
            f.memory_tags.value=row?JSON.parse(row.getAttribute('data-tags')).join(', '):'';
            f.memory_value.value=row?row.querySelector('.nw-mem-value').textContent:'';
            counted();
            editor.scrollIntoView({block:'nearest'});
            f.memory_key.focus();
        }
        root.querySelector('[data-nw-mem-add]').addEventListener('click', function(){ openEditor(null); });
        root.querySelector('[data-nw-mem-cancel]').addEventListener('click', function(){ editor.hidden=true; });
        root.querySelector('[data-nw-mem-toggle]').addEventListener('click', function(){
            imp.hidden=!imp.hidden; this.setAttribute('aria-expanded', String(!imp.hidden));
        });
        if(!list) return;
        var rows=[].slice.call(list.querySelectorAll('.nw-mem-row'));
        var search=root.querySelector('[data-nw-mem-search]'), sort=root.querySelector('[data-nw-mem-sort]');
        var all=list.querySelector('[data-nw-mem-all]'), bulk=list.querySelector('[data-nw-mem-bulk]');
        var none=list.querySelector('.nw-mem-none'), tag='';
        rows.forEach(function(r){
            var v=r.querySelector('.nw-mem-value'), more=r.querySelector('.nw-mem-more');
            r.nwText=(r.getAttribute('data-key')+' '+JSON.parse(r.getAttribute('data-tags')).join(' ')+' '+v.textContent).toLowerCase();
            if(v.scrollHeight>v.clientHeight+1){ more.hidden=false; }
            more.addEventListener('click', function(){
                var open=r.classList.toggle('is-open');
                more.textContent=more.getAttribute(open?'data-less':'data-more');
            });
            r.querySelector('[data-nw-mem-edit]').addEventListener('click', function(){ openEditor(r); });
        });
        function checked(){ return rows.filter(function(r){ return !r.hidden && r.firstElementChild.checked; }); }
        function sync(){
            var n=checked().length, vis=rows.filter(function(r){ return !r.hidden; }).length;
            bulk.disabled=n===0;
            all.checked=n>0 && n===vis;
            all.indeterminate=n>0 && n<vis;
        }
        function filter(){
            var q=search.value.trim().toLowerCase(), shown=0;
            rows.forEach(function(r){
                var ok=(!q || r.nwText.indexOf(q)>-1)
                    && (!tag || JSON.parse(r.getAttribute('data-tags')).indexOf(tag)>-1);
                r.hidden=!ok;
                if(!ok){ r.firstElementChild.checked=false; } else { shown++; }
            });
            none.hidden=shown>0;
            sync();
        }
        search.addEventListener('input', filter);
        root.querySelectorAll('.nw-mem-chip').forEach(function(c){
            c.addEventListener('click', function(){
                tag=c.getAttribute('data-tag');
                root.querySelectorAll('.nw-mem-chip').forEach(function(o){ o.setAttribute('aria-pressed', String(o===c)); });
                filter();
            });
        });
        sort.addEventListener('change', function(){
            var by=sort.value, ul=list.querySelector('.nw-mem-rows');
            rows.sort(function(a,b){
                if(by==='name'){ return a.getAttribute('data-key').localeCompare(b.getAttribute('data-key')); }
                var d=a.getAttribute('data-updated')-b.getAttribute('data-updated');
                return by==='old'?d:-d;
            }).forEach(function(r){ ul.appendChild(r); });
        });
        list.addEventListener('change', function(e){
            if(e.target===all){ rows.forEach(function(r){ if(!r.hidden){ r.firstElementChild.checked=all.checked; } }); }
            sync();
        });
        bulk.addEventListener('click', function(){
            var n=checked().length; if(!n) return;
            var ask=function(){ list.submit(); };
            if(typeof window.nibwpConfirm!=='function'){ return ask(); }
            window.nibwpConfirm({ message:bulkMsg.text, confirmLabel:bulkMsg.ok, onConfirm:ask });
        });
    })();
    </script>
    <?php
    nibwp_render_admin_footer();
}
