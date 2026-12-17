<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit();
}

/**
 * Skill Manifest — MyListing Pro.
 *
 * A complete MyListing directory from one sentence: the listing type with its
 * fields, single page, preview card, search forms and reviews; categories
 * with icons and colors; sample listings; and its place on the Explore and
 * Add Listing pages. Then bulk imports from CSV and an audit that fixes what
 * it safely can.
 */

return [
    'id'             => 'mylisting-pro',
    'name'           => 'MyListing Pro',
    'tagline'        => 'A complete MyListing directory from one sentence, then imports and audits',
    'description'    => 'Describe the directory you want, or pick one of nine ready-made blueprints (restaurants, stays, tours, events, real estate, jobs, cars, professionals, places), and get a finished listing type: fields, a listing page with the right tabs and blocks, quick actions, the preview card, search filters, explore tabs, sorting and review categories, all derived from the fields. Its categories arrive with icons and colors, sample listings fill it, and it appears on your Explore and Add Listing pages. Import hundreds of listings from a spreadsheet with columns matched for you, addresses geocoded and images copied in. Audit any directory for listings missing from the map, stars not shown, fields nobody sees, and fix the safe ones in one go.',
    'vendor'         => 'NIBWP',
    'version'        => '1.0.0',
    'category'       => 'themes',
    'premium'        => true,
    'required_plans' => ['pro', 'agency', 'lifetime'],
    'requires'       => ['mylisting'],
    'entitlements'   => ['skill:mylisting', 'skill:mylisting-pro', 'integration:mylisting'],
    'features'       => [
        'A whole directory from one sentence or one of nine blueprints',
        'Listing page, preview card, filters, sorting and reviews derived from the fields',
        'Categories with icons and colors, sample listings, Explore and Add Listing pages',
        'Rebuild an existing listing type without touching its listings',
        'Edit any listing type step by step: a new field lands on the page, filters and card in one go',
        'Spreadsheet import: columns matched, addresses geocoded, images copied, duplicates updated',
        'Audit with safe fixes: map rows, stars, expiry dates, preview cards',
        'Saved through MyListing\'s own editor and field code, never raw data',
    ],
    'ability_files' => [
        'abilities/build.php',
        'abilities/import.php',
        'abilities/audit.php',
        'abilities/edit.php',
    ],
    'instructions_file' => 'SKILL.md',
    'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11z"/><path d="m9.5 10 1.8 1.8L15 8"/></svg>',

    'use_when' => 'The site runs the MyListing theme and the user wants a directory (or a new listing type) built, rebuilt, changed, filled with listings from a file or list, or checked. Owns "build me a restaurant directory", "add a hotels section", "add a parking filter to my restaurants", "import these places", "why are my listings not on the map".',

    'triggers' => [
        '/(?i)\bmy\s?listing\b/',
        '/(?i)\blisting types?\b/',
        '/(?i)\b(?:build|create|make|set up|launch|start|add)\b[^.\n]{0,60}\b(?:directory|listing site|listings? section|listing type)\b/',
        '/(?i)\bimport\b[^.\n]{0,60}\blistings?\b/',
        '/(?i)\b(?:audit|check|fix)\b[^.\n]{0,60}\b(?:directory|listings?)\b/',
    ],
    'commands' => [
        '/mylisting'        => ['description' => 'Build a complete MyListing directory from a sentence or a blueprint.'],
        '/mylisting-import' => ['description' => 'Import listings from CSV or a list.'],
        '/mylisting-audit'  => ['description' => 'Audit a directory and apply the safe fixes.'],
        '/mylisting-edit'   => ['description' => 'Change a listing type: fields, blocks, tabs, filters, card, sorting.'],
    ],
    'mandatory_routing' => [
        'preflight_required' => true,
        'preflight_ability'  => 'nibwp/skill-preflight',
        'pipeline' => [
            [
                'ability'       => 'nibwp/load-skill-playbook',
                'args_template' => ['skill_id' => 'mylisting-pro'],
                'why'           => 'Read SKILL.md: the spec, field shorthands, blueprints and the rules.',
            ],
            [
                'ability'       => 'nibwp/mylisting-info',
                'args_template' => [],
                'why'           => 'What exists: listing types, taxonomies, Explore and Add Listing pages, paid listings, Elementor.',
            ],
            [
                'ability'       => 'nibwp/mylisting-pro-blueprints',
                'args_template' => ['action' => 'list'],
                'why'           => 'Start from the closest blueprint instead of a blank spec.',
            ],
            [
                'ability'       => 'nibwp/mylisting-pro-build',
                'args_template' => ['spec' => '{the directory}', 'dry_run' => true],
                'why'           => 'Compile, check and score. Fix every error before saving.',
            ],
            [
                'ability'       => 'nibwp/skill-preflight',
                'args_template' => ['skill_id' => 'mylisting-pro'],
                'why'           => 'New type or rebuild, sample listings as draft or published or none, and the pages. Mints the token saving needs.',
            ],
            [
                'ability'       => 'nibwp/mylisting-pro-build',
                'args_template' => ['spec' => '{the same spec}', 'dry_run' => false, '_preflight_token' => '{from_preflight.token}'],
                'why'           => 'Save the type, terms, samples and pages.',
            ],
            [
                'ability'       => 'nibwp/mylisting-pro-audit',
                'args_template' => ['type' => '{slug}'],
                'why'           => 'Confirm the directory is whole.',
            ],
        ],
        'forbidden_actions' => [
            'Writing case27_listing_type_* meta or listing meta directly — go through these tools so MyListing\'s editor, tables and search index stay right',
            'Inventing reviews or ratings for real businesses',
            'Publishing sample listings without the user choosing to',
            'Rebuilding an existing type without saying its fields will be replaced by the spec\'s',
        ],
        'before_answering' => 'Do not hand-write the five type sections. New directory: compose a spec (SKILL.md), usually from a blueprint, check it with nibwp/mylisting-pro-build dry_run:true, then save it with the preflight token. Changing a type that exists (a field, block, tab, filter, card line, sort, quick action): nibwp/mylisting-pro-edit with ops, dry_run first; no rebuild. Fill directories with nibwp/mylisting-pro-import or nibwp/mylisting-listings-write.',
    ],
    'preflight_questions' => [
        [
            'key'       => 'mylisting_mode',
            'prompt'    => 'Create a new listing type, or rebuild an existing one (its fields are replaced by the spec\'s; listings keep their values)?',
            'choices'   => ['new_type', 'update_type'],
            'type'      => 'enum',
            'required'  => true,
            'cache_key' => 'mylisting_mode',
            'cache'     => false,
        ],
        [
            'key'            => 'mylisting_type',
            'prompt'         => 'Which listing type (slug)?',
            'type'           => 'string',
            'conditional_on' => ['mylisting_mode' => 'update_type'],
            'cache_key'      => 'mylisting_type',
            'cache'          => false,
        ],
        [
            'key'       => 'mylisting_samples',
            'prompt'    => 'Add the sample listings as drafts, publish them, or skip them?',
            'choices'   => ['draft', 'publish', 'none'],
            'type'      => 'enum',
            'required'  => false,
            'cache_key' => 'mylisting_samples',
        ],
        [
            'key'       => 'mylisting_pages',
            'prompt'    => 'Show it on the Explore and Add Listing pages: add it to the existing pages, create new pages, or skip?',
            'choices'   => ['add_to_existing', 'create_new', 'skip'],
            'type'      => 'enum',
            'required'  => false,
            'cache_key' => 'mylisting_pages',
        ],
    ],
];
