<?php
declare(strict_types=1);

/**
 * Purpose: Dispatch one storefront/business section strictly through a fixed whitelist of PHP view templates.
 * Inputs: $viewsDir (string), $section (array), $context (array).
 * Outputs: Safe rendered HTML string or empty string if disabled/invalid.
 * Security notes: Never constructs file paths from raw user input; maps section/variant pairs via static allowlist.
 * Uses: app/views/storefront/sections/{section}/{variant}.php.
 */

/**
 * Render one validated page section using the static section/variant template whitelist.
 *
 * @param string $viewsDir Absolute path to app/views directory.
 * @param array<string, mixed> $section Validated section entry.
 * @param array<string, mixed> $context Shared view variables (business, products, services, etc.).
 * @return string Rendered HTML.
 */
function render_section(string $viewsDir, array $section, array $context): string
{
    if (empty($section['enabled'])) {
        return '';
    }

    static $templateMap = [
        'announcement' => ['a' => 'storefront/sections/announcement/a'],
        'header' => ['a' => 'storefront/sections/header/a'],
        'hero' => [
            'a' => 'storefront/sections/hero/a',
            'b' => 'storefront/sections/hero/b',
            'c' => 'storefront/sections/hero/c',
            'd' => 'storefront/sections/hero/d',
        ],
        'featured_products' => [
            'a' => 'storefront/sections/featured_products/a',
            'b' => 'storefront/sections/featured_products/b',
        ],
        'categories' => [
            'a' => 'storefront/sections/categories/a',
            'b' => 'storefront/sections/categories/b',
        ],
        'services' => [
            'a' => 'storefront/sections/services/a',
            'b' => 'storefront/sections/services/b',
        ],
        'portfolio' => [
            'a' => 'storefront/sections/portfolio/a',
            'b' => 'storefront/sections/portfolio/b',
        ],
        'how_i_work' => [
            'a' => 'storefront/sections/how_i_work/a',
            'b' => 'storefront/sections/how_i_work/b',
        ],
        'testimonials' => [
            'a' => 'storefront/sections/testimonials/a',
            'b' => 'storefront/sections/testimonials/b',
        ],
        'about' => [
            'a' => 'storefront/sections/about/a',
            'b' => 'storefront/sections/about/b',
        ],
        'trust_strip' => [
            'a' => 'storefront/sections/trust_strip/a',
            'b' => 'storefront/sections/trust_strip/b',
        ],
        'enquiry' => [
            'a' => 'storefront/sections/enquiry/a',
            'b' => 'storefront/sections/enquiry/b',
        ],
        'footer' => ['a' => 'storefront/sections/footer/a'],
    ];

    $key = (string) ($section['key'] ?? '');
    $variant = (string) ($section['variant'] ?? 'a');
    $template = $templateMap[$key][$variant] ?? ($templateMap[$key]['a'] ?? null);
    if ($template === null) {
        return '';
    }

    $data = array_merge($context, ['section' => $section]);
    return render_view($viewsDir, $template, $data);
}
