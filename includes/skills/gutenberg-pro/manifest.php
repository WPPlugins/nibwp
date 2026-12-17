<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit();
}

/**
 * Skill Manifest — Gutenberg Pro.
 *
 * Pages, posts, patterns, template parts and templates built with core
 * blocks by asking: from a prompt, HTML or a URL. Every block is written the
 * way the editor saves it, on the theme's own colors, sizes and spacing, so
 * it opens without "unexpected content". Existing pages are changed block by
 * block; untouched blocks keep their exact markup.
 */

return [
    'id'             => 'gutenberg-pro',
    'name'           => 'Gutenberg Pro',
    'tagline'        => 'Build and edit anything with core blocks by asking: pages, patterns, template parts and templates',
    'description'    => 'Ask for a page, a section, a pattern or a header and get real core blocks: groups, columns, covers, buttons, images, lists, FAQs, post grids and more, on your theme’s colors, font sizes and spacing. Paste HTML or share a URL and it is rebuilt as editable blocks, not a Custom HTML block. Change an existing page one block at a time without rebuilding it; untouched blocks stay exactly as they were. Turn classic posts into blocks. Audit a page or the whole site and apply the safe fixes. Every block is written the way the editor saves it, so it opens cleanly, and every change can be undone from History.',
    'vendor'         => 'NIBWP',
    'version'        => '1.0.0',
    'category'       => 'page-builders',
    'premium'        => true,
    'required_plans' => ['pro', 'agency', 'lifetime'],
    'requires'       => ['gutenberg'],
    'entitlements'   => ['skill:gutenberg', 'skill:gutenberg-pro', 'integration:gutenberg'],
    'features'       => [
        'Build anything by prompt: pages, posts, sections into a page, patterns, template parts and templates',
        'HTML or a live page → editable core blocks',
        'On the theme’s design system: colors, gradients, font sizes, spacing and shadows by name',
        'Blocks written exactly as the editor saves them: no "unexpected content"',
        'Edit existing pages surgically: one setting, one text, move, duplicate, delete, find and replace, restyle every button at once',
        'Classic posts converted to blocks',
        'Audit a page or the whole site; safe fixes applied for you',
        'Every change one click from Undo in History',
    ],
    'ability_files' => [
        'abilities/build.php',
        'abilities/edit.php',
    ],
    'instructions_file' => 'authoring/SKILL.md',
    'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><path d="M17 14v6M14 17h6"/></svg>',

    'use_when' => 'The user wants anything built, changed, converted or audited with the WordPress block editor (Gutenberg, core blocks) on this site: a page, post, section, pattern, header, footer, template, or blocks in an existing page. Owns it however it is phrased, unless the page is built with another page builder.',

    'triggers' => [
        '/(?i)\b(?:gutenberg|block editor|site editor|core blocks?)\b/',
        '/(?i)<!--\s*wp:[a-z]/',
        '/(?i)\b(?:block pattern|synced pattern|template part|reusable block)\b/',
        '/(?i)\b(?:create|build|make|design|add|generate|redesign|rebuild|style|restyle|convert|edit|change|update)\b[^.\n]{0,80}\b(?:gutenberg|blocks?)\b/',
    ],
    'commands' => [
        '/gutenberg'         => ['description' => 'Build anything with core blocks from a prompt, HTML or a URL.'],
        '/gutenberg-edit'    => ['description' => 'Change an existing block page without rebuilding it.'],
        '/gutenberg-audit'   => ['description' => 'Audit a block page or the whole site.'],
        '/gutenberg-convert' => ['description' => 'Turn a classic post into blocks.'],
    ],
    'mandatory_routing' => [
        'preflight_required' => true,
        'preflight_ability'  => 'nibwp/skill-preflight',
        'pipeline' => [
            [
                'ability'       => 'nibwp/design-direction',
                'args_template' => ['purpose' => '{what the user asked for, in their words}'],
                'why'           => 'For new pages: decide how it should look first. Skip for edits, or if Design Skills is off.',
            ],
            [
                'ability'       => 'nibwp/load-skill-playbook',
                'args_template' => ['skill_id' => 'gutenberg-pro'],
                'why'           => 'Read SKILL.md: the spec, style shorthands, layouts and the rules.',
            ],
            [
                'ability'       => 'nibwp/gutenberg-site',
                'args_template' => ['action' => 'status'],
                'why'           => 'The theme’s colors, sizes, spacing and widths to build with, and whether it is a block theme.',
            ],
            [
                'ability'       => 'nibwp/skill-preflight',
                'args_template' => ['skill_id' => 'gutenberg-pro'],
                'why'           => 'Where to save (new page, update, pattern, template part) and the title. Mints the _preflight_token saving needs.',
            ],
            [
                'ability'       => 'nibwp/gutenberg-pro-build',
                'args_template' => ['dry_run' => true],
                'why'           => 'Check, score and render. Fix every failed item.',
            ],
            [
                'ability'       => 'nibwp/gutenberg-pro-build',
                'args_template' => ['dry_run' => false, '_preflight_token' => '{from_preflight.token}'],
                'why'           => 'Save. Images are copied to the Media Library.',
            ],
        ],
        'forbidden_actions' => [
            'A Custom HTML block for content core blocks can hold',
            'Writing block markup by hand when a spec node can say it — hand-written markup breaks in the editor',
            'Rebuilding a whole page to change part of it — use nibwp/gutenberg-pro-edit',
            'Hex colors and pixel sizes when the theme has a preset for them — use the slugs from nibwp/gutenberg-site',
            'Writing post_content directly instead of through these tools',
        ],
        'before_answering' => 'Do not improvise markup. Compose a spec (SKILL.md), check it with nibwp/gutenberg-pro-build dry_run:true, then save it with the preflight token. For changes to an existing page, read it with nibwp/gutenberg-content and change it with nibwp/gutenberg-pro-edit.',
    ],
    'preflight_questions' => [
        [
            'key'       => 'gutenberg_mode',
            'prompt'    => 'Where should it go: a new page, a new post, an existing page (update), a pattern, a template part (header/footer) or a template?',
            'choices'   => ['new_page', 'new_post', 'update', 'pattern', 'template_part', 'template'],
            'type'      => 'enum',
            'required'  => true,
            'cache_key' => 'gutenberg_mode',
        ],
        [
            'key'            => 'gutenberg_title',
            'prompt'         => 'Title?',
            'type'           => 'string',
            'conditional_on' => ['gutenberg_mode' => 'new_page'],
            'cache_key'      => 'gutenberg_title',
            'cache'          => false,
        ],
        [
            'key'            => 'gutenberg_post_id',
            'prompt'         => 'Which page or post (ID)?',
            'type'           => 'integer',
            'conditional_on' => ['gutenberg_mode' => 'update'],
            'cache_key'      => 'gutenberg_post_id',
        ],
        [
            'key'       => 'gutenberg_status',
            'prompt'    => 'Save as draft or publish?',
            'choices'   => ['draft', 'publish'],
            'type'      => 'enum',
            'required'  => false,
            'cache_key' => 'gutenberg_status',
        ],
    ],
];
