<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit();
}

/**
 * Skill Manifest — Astra Pro.
 *
 * A whole Astra site look from one sentence: palette, fonts, buttons,
 * container, header and footer, sticky and transparent header, Custom
 * Layouts (top bar, 404, call to action), page settings and the Astra Pro
 * modules they need, and ready pages from NibWP's own site kits. Then an
 * audit with safe fixes. Nothing is downloaded from any server.
 */

return [
    'id'             => 'astra-pro',
    'name'           => 'Astra Pro',
    'tagline'        => 'A whole Astra site from one sentence: design, header, footer, Custom Layouts and ready pages',
    'description'    => 'Describe the site, or pick one of eight ready-made styles (business, restaurant, agency, shop, wellness, blog, SaaS, local service), and Astra gets its whole look in one go: a readable palette by role, Google fonts, buttons, container, a header and footer with a call to action and a phone menu that works, a sticky or transparent header, Custom Layouts such as a promo bar, a 404 page or a call to action inside posts, and landing pages without title or sidebar. Add ready pages (Home, About, Services, Contact) built from core blocks that follow the palette, with a menu, all from kits built into NibWP with nothing downloaded. Then audit the site for a missing phone menu, placeholder text, hard-to-read colors, remote fonts, modules left on or off, and Custom Layouts that never show, and fix the safe ones in one go.',
    'vendor'         => 'NIBWP',
    'version'        => '1.0.0',
    'category'       => 'themes',
    'premium'        => true,
    'required_plans' => ['pro', 'agency', 'lifetime'],
    'requires'       => ['astra'],
    'entitlements'   => ['skill:astra', 'skill:astra-pro', 'integration:astra'],
    'features'       => [
        'A whole site look from one sentence or one of eight styles',
        'Palette by role with a contrast check, Google fonts, buttons, container',
        'Header and footer presets with a call to action and a working phone menu',
        'Sticky and transparent header, with the Astra Pro modules they need',
        'Custom Layouts with display rules: promo bar, 404 page, in-content call to action',
        'Ready pages from built-in kits: Home, About, Services, Contact, with a menu',
        'Audit with safe fixes: phone menu, theme credit, local fonts, modules',
        'Saved through Astra\'s own settings and hooks, every change undoable',
    ],
    'ability_files' => [
        'abilities/build.php',
        'abilities/audit.php',
    ],
    'instructions_file' => 'SKILL.md',
    'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4 21h3.2l1.7-4h6.2l1.7 4H20L12 3z"/><path d="M17.5 3.5l.6 1.4 1.4.6-1.4.6-.6 1.4-.6-1.4-1.4-.6 1.4-.6z"/></svg>',

    'use_when' => 'The site runs the Astra theme (with or without Astra Pro) and the user wants its look made or changed as a whole, a header or footer rebuilt, Custom Layouts, ready pages for a new site, or the Astra setup checked. Owns "give my Astra site a restaurant look", "make the header sticky with a booking button", "add a promo bar above the header", "build me a home, about and contact page in Astra", "audit my Astra site".',

    'triggers' => [
        '/(?i)\bastra\b/',
        '/(?i)\b(?:custom layouts?|site builder)\b/',
        '/(?i)\b(?:sticky|transparent)\s+header\b/',
        '/(?i)\bmega\s?menus?\b/',
    ],
    'commands' => [
        '/astra'       => ['description' => 'Give an Astra site its whole look from a sentence or a style.'],
        '/astra-audit' => ['description' => 'Audit an Astra site and apply the safe fixes.'],
    ],
    'mandatory_routing' => [
        'preflight_required' => true,
        'preflight_ability'  => 'nibwp/skill-preflight',
        'pipeline' => [
            [
                'ability'       => 'nibwp/load-skill-playbook',
                'args_template' => ['skill_id' => 'astra-pro'],
                'why'           => 'Read SKILL.md: the spec, the styles and the rules.',
            ],
            [
                'ability'       => 'nibwp/astra-info',
                'args_template' => [],
                'why'           => 'What exists: Astra Pro and its modules, the current palette, fonts, header, footer and Custom Layouts.',
            ],
            [
                'ability'       => 'nibwp/astra-pro-styles',
                'args_template' => ['action' => 'list'],
                'why'           => 'Start from the closest style instead of a blank spec.',
            ],
            [
                'ability'       => 'nibwp/astra-pro-build',
                'args_template' => ['spec' => '{the look}', 'dry_run' => true],
                'why'           => 'Check and score. Fix every error before saving.',
            ],
            [
                'ability'       => 'nibwp/skill-preflight',
                'args_template' => ['skill_id' => 'astra-pro'],
                'why'           => 'Replace or keep the header and footer; publish the Custom Layouts and pages or keep them as drafts. Mints the token saving needs.',
            ],
            [
                'ability'       => 'nibwp/astra-pro-build',
                'args_template' => ['spec' => '{the same spec}', 'dry_run' => false, '_preflight_token' => '{from_preflight.token}'],
                'why'           => 'Save the look.',
            ],
            [
                'ability'       => 'nibwp/astra-pro-audit',
                'args_template' => [],
                'why'           => 'Confirm nothing is left half done.',
            ],
        ],
        'forbidden_actions' => [
            'Writing the astra-settings option or Custom Layout meta directly — go through these tools so Astra\'s hooks, caches and both palette copies stay right',
            'Turning on a Custom Layout\'s PHP code option',
            'Hiding the white label branding without the user saying so',
        ],
        'before_answering' => 'Do not hand-write astra-settings keys for a whole look. Compose a spec (SKILL.md), usually from a style, check it with nibwp/astra-pro-build dry_run:true, then save it with the preflight token. One change (a color, the button text, one layout) is a direct call to nibwp/astra-design, nibwp/astra-header-footer or nibwp/astra-layouts without the build.',
    ],
    'preflight_questions' => [
        [
            'key'       => 'astra_header_footer',
            'prompt'    => 'Replace the current header and footer with the new ones, or keep them as they are?',
            'choices'   => ['replace', 'keep'],
            'type'      => 'enum',
            'required'  => true,
            'cache_key' => 'astra_header_footer',
            'cache'     => false,
        ],
        [
            'key'       => 'astra_layouts_status',
            'prompt'    => 'Publish the new Custom Layouts and pages right away, or save them as drafts to look at first?',
            'choices'   => ['publish', 'draft'],
            'type'      => 'enum',
            'required'  => false,
            'cache_key' => 'astra_layouts_status',
        ],
    ],
];
