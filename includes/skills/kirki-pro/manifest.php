<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit();
}

/**
 * Skill Manifest — Kirki Pro.
 *
 * HTML / URL / screenshot / brief → validated Kirki pages, a whole site from
 * one plan, and upkeep of what is already built, all through the Kirki
 * integration.
 *
 * Kirki keeps a page as a map of elements styled by style blocks, publishes
 * through its own version history, and shares a class manager and design
 * variables across the site. This skill builds the way a careful designer
 * works in it: variables and shared classes first, BEM classes instead of the
 * same style pasted on every element, phone and tablet values on everything
 * big, one h1, alt text, links that go somewhere, and SEO settings filled in.
 * Every tree is checked by the same code that writes it before anything is
 * saved, and every write is a version the owner can roll back in Kirki.
 *
 * Persistence belongs to the Kirki integration
 * (includes/premium/integrations/kirki.php). No $wpdb write, wp_insert_post or
 * update_post_meta in these files — tests/skills/kirki-pro-check.php parses
 * the sources and fails if one appears.
 */

return [
    'id'             => 'kirki-pro',
    'name'           => 'Kirki Pro',
    'tagline'        => 'Turn HTML, URLs, screenshots or a brief into real Kirki pages and whole sites: design variables, global classes, header and footer, SEO, all checked before anything is written',
    'description'    => 'Paste HTML, share a URL, describe a screenshot or say what you want, and the agent builds it in Kirki as real elements: sections, containers, headings, text with bold, italic and links, buttons, images, icons, video, lists and forms. CSS becomes Kirki global classes and media queries become its tablet and mobile values. Plan a whole site in one go: colors, sizes and fonts as Kirki variables, shared classes, the site header and footer as components, every page with its SEO title and description, the home page, and links between pages that resolve to the real URLs. Repeated cards such as a team, a menu or projects become a Kirki CMS collection with typed fields and one card bound to them, so the next one is added in the CMS. Existing pages can be inspected (outline, heading order, alt text, dead links, phone sizes, missing SEO), refined element by element, searched and updated across the whole site, rolled back to an earlier version, and kept tidy by removing classes nothing uses.',
    'vendor'         => 'NIBWP',
    'version'        => '1.0.0',
    'category'       => 'page-builders',
    'premium'        => true,
    'price'          => 49,
    'required_plans' => ['pro', 'agency', 'lifetime'],
    'requires'       => ['kirki'],
    'entitlements'   => ['skill:kirki', 'skill:kirki-pro', 'integration:kirki'],
    'integration_files' => ['kirki'],
    'features'       => [
        'HTML, a URL, a screenshot or a plain brief becomes a real Kirki page',
        'A whole site from one plan: variables, shared classes, header, footer, pages, SEO and home page',
        'Links between pages written as page:<slug> and turned into real URLs',
        'CSS class rules become Kirki global classes; media queries become tablet and mobile values',
        'Colors, sizes and fonts saved as Kirki variables and used as var(--name)',
        'Every tree checked by the same code that writes it before anything is saved',
        'Inspect any page: outline, headings, alt text, dead links, phone sizes, SEO, versions',
        'Refine one element by name or by its words, without rebuilding the page',
        'Find and replace words or links across every page and component',
        'Restore an earlier version from Kirki\'s own history',
        'Responsive blueprints for hero, features, CTA, pricing, testimonials, FAQ, stats, contact, header and footer',
        'Repeated cards (team, menu, projects) become a Kirki CMS collection with typed fields and one bound card',
        'Whole-site plans can carry CMS collections and their entries, listed on any page',
        'Tabs, sliders and lists filled from posts or the CMS, with their active states styled',
        'Dry run by default; every write is a Kirki version the owner can roll back',
    ],
    'ability_files' => [
        'abilities/convert.php',
        'abilities/build.php',
        'abilities/site.php',
        'abilities/refine.php',
        'abilities/inspect.php',
        'abilities/cms.php',
    ],
    'instructions_file' => 'authoring/SKILL.md',
    'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/></svg>',

    // ─── v2 routing contract ──────────────────────────────────────────────
    'use_when' => 'The user wants anything built, rebuilt, converted, restyled, reviewed or updated in Kirki on this site: a page, a whole site, a section, a header or footer, a component, classes, variables, CMS collections listed on pages, SEO of Kirki pages, or a change across many Kirki pages. Owns it however it is phrased. Kirki content lives in its own post meta and version tables, not post_content or blocks — never build a Kirki page through a generic post ability.',

    'triggers' => [
        '/(?i)\b(?:convert|rebuild|port|turn|make|build)\b[^.\n]{0,40}\bkirki\b/',
        '/(?i)\bkirki\b[^.\n]{0,40}\b(?:page|site|website|template|component|symbol|section|element|class|variable|header|footer|hero|layout|seo)\b/',
        '/(?i)\b(?:html|url|page|file|image|screenshot|mockup|design)\b[^.\n]{0,40}\b(?:to|into|as|in|with)\b[^.\n]{0,20}\bkirki\b/',
        '/(?i)\b(?:audit|check|review|inspect)\b[^.\n]{0,30}\bkirki\b/',
        '/(?i)\b(?:create|build|make|design|add|generate|produce|craft|redesign|rebuild|style|restyle|refine)\b[^.\n]{0,80}\bkirki\b/',
        '/(?i)\bkirki\b[^.\n]{0,80}\b(?:create|build|make|design|add|generate|produce|craft|redesign|rebuild|style|restyle|refine)\b/',
    ],
    'commands' => [
        '/kirki' => [
            'description' => 'Build HTML / a URL / a screenshot / a brief as a Kirki page or section.',
        ],
        '/kirki-site' => [
            'description' => 'Plan and build a whole Kirki site: variables, classes, header, footer, pages, SEO.',
        ],
        '/kirki-convert' => [
            'description' => 'Produce the Kirki tree and classes without writing anything.',
        ],
        '/kirki-inspect' => [
            'description' => 'Audit a Kirki page: outline, problems, SEO, classes, versions.',
        ],
        '/kirki-refine' => [
            'description' => 'Change elements of a Kirki page in place.',
        ],
        '/kirki-cms' => [
            'description' => 'Turn repeated cards into a Kirki CMS collection and a list bound to it.',
        ],
    ],
    'mandatory_routing' => [
        'preflight_required' => false,
        'pipeline' => [
            [
                'ability'       => 'nibwp/kirki-status',
                'args_template' => [],
                'why'           => 'Is the Kirki builder running, Pro or not, and its breakpoints.',
            ],
            [
                'ability'       => 'nibwp/design-direction',
                'args_template' => ['purpose' => '{what the user asked for, in their words}'],
                'why'           => 'Decide how this site should look before building anything. Skip only if the Design Skills skill is switched off.',
            ],
            [
                'ability'       => 'nibwp/kirki-list-classes',
                'args_template' => [],
                'why'           => 'The site\'s existing classes, variables and fonts. Reuse them before inventing new ones.',
            ],
            [
                'ability'       => 'nibwp/kirki-pro-convert',
                'args_template' => ['html' => '{the markup}', 'section_type' => '{or a blueprint for a brief}'],
                'why'           => 'Tree, classes and a validation report with nothing written. Fix every error here.',
            ],
            [
                'ability'       => 'nibwp/kirki-pro-build',
                'args_template' => ['dry_run' => true],
                'why'           => 'Where it would land and what it would create, before writing. For several pages use nibwp/kirki-pro-site instead.',
            ],
            [
                'ability'       => 'nibwp/kirki-pro-build',
                'args_template' => ['dry_run' => false],
                'why'           => 'Write it through the integration once the dry run is clean.',
            ],
        ],
        'forbidden_actions' => [
            'Writing Kirki content through nibwp/wp-create-post, post_content, post meta or SQL — Kirki keeps pages in its own meta and version tables',
            'Element types that are not Kirki elements — check nibwp/kirki-list-elements',
            'Pasting the same style onto many elements — make a global class',
            'Hard-coding the brand color on every element — save it as a variable and use var(--name)',
            'Rebuilding a page to change one element — use nibwp/kirki-pro-refine',
            'Publishing over an unpublished draft someone made in the Kirki editor without asking — the write refuses unless overwrite_draft',
            'Changing classes the site already uses (update_classes) unless the user asked for a site-wide restyle',
            'Running kirki-replace-text with dry_run: false before showing the owner the dry run',
        ],
        'before_answering' => 'Validate before you build: convert first, dry run next, write last. Build with variables and classes, not repeated inline styles, and give every big heading a phone size. New pages are drafts unless the owner said publish. After a build, run nibwp/kirki-pro-inspect and fix what it finds.',
    ],
    'preflight_questions' => [
        [
            'key'       => 'target',
            'prompt'    => 'Where should this go: a new page, an existing page, a whole new site, or a reusable component?',
            'choices'   => ['new_page', 'existing_page', 'site', 'component'],
            'type'      => 'enum',
            'required'  => true,
            'cache_key' => 'kirki_target',
            'cache'     => false,
        ],
        [
            'key'            => 'post_id',
            'prompt'         => 'Which page?',
            'type'           => 'integer',
            'conditional_on' => ['target' => 'existing_page'],
            'cache_key'      => 'kirki_post_id',
            'cache'          => false,
        ],
    ],
];
