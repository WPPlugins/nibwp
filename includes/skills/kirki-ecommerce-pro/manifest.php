<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit();
}

/**
 * Skill Manifest — Kirki eCommerce Pro.
 *
 * The Kirki eCommerce integration reads and writes every part of the store,
 * one record at a time. This skill is the work an owner actually asks for:
 * fill the catalog from a spreadsheet or move the WooCommerce store in, set
 * the store up from one plan, read how it is doing, and ship a pile of orders.
 * Each one checks everything before it writes, and dry_run is the default.
 *
 * Persistence belongs to the integration
 * (includes/premium/integrations/kirki-ecommerce.php). No $wpdb write,
 * wp_insert_post or option write in these files —
 * tests/skills/kirki-ecommerce-pro-check.php parses the sources and fails if
 * one appears.
 */

return [
    'id'             => 'kirki-ecommerce-pro',
    'name'           => 'Kirki eCommerce Pro',
    'tagline'        => 'Fill a Kirki eCommerce catalog from a spreadsheet or WooCommerce, set the store up from one plan, read how it is doing and ship orders in bulk',
    'description'    => 'Import products from a CSV, a file, a URL or a list: every row is checked first, the categories, tags and brands it names are made, and products that already exist are skipped or updated. Move the WooCommerce store on the same site into Kirki eCommerce with its own migration. Set the store up from one plan: settings group by group with every change shown from old to new value, payment methods on or off, and the store pages. Get a short report with sales against the period before, best sellers, orders waiting and stock running out. Work the order queue: ship many orders at once with their tracking numbers, or mark them delivered.',
    'vendor'         => 'NIBWP',
    'version'        => '1.0.0',
    'category'       => 'ecommerce',
    'premium'        => true,
    'price'          => 49,
    'required_plans' => ['pro', 'agency', 'lifetime'],
    'requires'       => ['kirki-ecommerce'],
    'entitlements'   => ['skill:kirki-ecommerce', 'skill:kirki-ecommerce-pro', 'integration:kirki-ecommerce'],
    'integration_files' => ['kirki-ecommerce'],
    'features'       => [
        'Import products from a CSV, a file in uploads, a URL or a list, with a dry run that names every bad row',
        'Categories, tags and brands named in the rows are made before the products',
        'Products that already exist (same SKU, slug or title) are skipped or updated',
        'Large catalogs in batches that pick up where the last one stopped',
        'Move the WooCommerce store on this site in with Kirki eCommerce\'s own migration',
        'Set the store up from one plan, every setting shown from old to new value first',
        'Payment methods switched on or off and missing store pages recreated',
        'A store report: sales against the period before, best sellers, orders waiting, low stock',
        'Ship many orders at once with tracking numbers, or mark them delivered',
    ],
    'ability_files' => [
        'abilities/import.php',
        'abilities/setup.php',
        'abilities/report.php',
        'abilities/fulfil.php',
    ],
    'instructions_file' => 'authoring/SKILL.md',
    'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>',

    // ─── v2 routing contract ──────────────────────────────────────────────
    'use_when' => 'The user wants store-level work on a Kirki eCommerce store: importing or moving in many products (CSV, spreadsheet, URL, list, from WooCommerce), setting the store up (settings, payments, categories, store pages), a report on how the store is doing, or shipping / delivering several orders at once. One product, one order or one setting at a time belongs to the kirki-shop-* integration abilities.',

    'triggers' => [
        '/(?i)\bkirki\b[^.\n]{0,40}\b(?:e-?commerce|shop|store)\b/',
        '/(?i)\b(?:import|upload|bulk add|move|migrate)\b[^.\n]{0,40}\b(?:products?|catalog(?:ue)?)\b[^.\n]{0,40}\bkirki\b/',
        '/(?i)\b(?:woo ?commerce)\b[^.\n]{0,30}\b(?:to|into)\b[^.\n]{0,20}\bkirki\b/',
        '/(?i)\bkirki\b[^.\n]{0,60}\b(?:orders?|sales|revenue|best ?sellers?|stock|ship|tracking|payments?)\b/',
    ],
    'commands' => [
        '/kirki-shop-import' => ['description' => 'Import products from a CSV, a file, a URL or WooCommerce (dry run first).'],
        '/kirki-shop-setup'  => ['description' => 'Set the store up from one plan: settings, payments, categories, pages.'],
        '/kirki-shop-report' => ['description' => 'How the store is doing: sales, best sellers, orders waiting, stock.'],
        '/kirki-shop-ship'   => ['description' => 'The order queue, and shipping or delivering many orders at once.'],
    ],
    'mandatory_routing' => [
        'preflight_required' => false,
        'pipeline' => [
            [
                'ability'       => 'nibwp/kirki-shop-status',
                'args_template' => [],
                'why'           => 'What the store has: currency, setup checklist, payments, what needs attention.',
            ],
            [
                'ability'       => 'nibwp/kirki-shop-pro-import',
                'args_template' => ['source' => '{csv|file|url|rows|woocommerce}', 'dry_run' => true],
                'why'           => 'Check every row before anything is written; show the owner new, existing and problem rows.',
            ],
            [
                'ability'       => 'nibwp/kirki-shop-pro-import',
                'args_template' => ['dry_run' => false],
                'why'           => 'Write once the dry run is clean; follow next_offset until it is null.',
            ],
        ],
        'forbidden_actions' => [
            'Writing products, orders or settings with SQL, post meta or options — Kirki eCommerce keeps them in its own tables',
            'Importing without a dry run first',
            'Moving WooCommerce in a second time without the owner asking (again: true creates every product twice)',
            'Inventing payment provider keys; online payments need the owner\'s own',
            'Shipping orders that are not paid without the owner saying so',
        ],
        'before_answering' => 'Dry run first, show the owner what would change, then write. Imported products are drafts unless the rows or status say published; say so. Quote report figures with their currency and period.',
    ],
    'preflight_questions' => [],
];
