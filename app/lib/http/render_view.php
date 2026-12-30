<?php
declare(strict_types=1);

/**
 * Purpose: Render a League Plates template file with shared HTML escaping registered.
 * Inputs: $viewsDir (string), $template (string), $data (array).
 * Outputs: Rendered HTML string.
 * Security notes: Registers escape_html as the template helper so all view output uses one escaper.
 * Uses: vendor/autoload.php (league/plates), app/lib/security/escape_html.php.
 */

use League\Plates\Engine;

/**
 * Render a Plates view template and return its HTML string.
 *
 * @param string $viewsDir Absolute path to app/views/.
 * @param string $template Template name relative to app/views/ (without .php).
 * @param array<string, mixed> $data Variables exposed to the template.
 * @return string
 */
function render_view(string $viewsDir, string $template, array $data = []): string
{
    $engine = new Engine(rtrim($viewsDir, '/'));

    // Register the single approved HTML escaper under a short helper name for templates.
    $engine->registerFunction('esc', static fn(?string $value): string => escape_html($value));

    return $engine->render($template, $data);
}
