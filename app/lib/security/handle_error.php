<?php
declare(strict_types=1);

/**
 * Purpose: Register global PHP error and exception handlers that log details and render a friendly 500 page.
 * Inputs: $settings (array) loaded from app/config/app_settings.php.
 * Outputs: Registers handlers; outputs app/views/error_500.php on uncaught exceptions.
 * Security notes: Never exposes stack traces, file paths, or SQL details to visitors.
 * Uses: app/lib/security/write_log.php, app/lib/security/escape_html.php, app/lib/http/render_view.php.
 */

/**
 * Attach exception and error handlers using the configured log and view paths.
 *
 * @param array<string, mixed> $settings Application settings array.
 * @return void
 */
function handle_error(array $settings): void
{
    $isProduction = (bool) ($settings['is_production'] ?? true);
    $logDir = (string) ($settings['paths']['logs'] ?? '');
    $viewsDir = (string) ($settings['paths']['views'] ?? '');
    $appName = (string) ($settings['app_name'] ?? 'Zyvora');

    // Keep raw PHP errors out of HTTP responses even in non-production environments.
    ini_set('display_errors', '0');
    ini_set('log_errors', '0');
    error_reporting(E_ALL);

    set_error_handler(static function (int $severity, string $message, string $file, int $line) use ($logDir): bool {
        // Respect the @ error-suppression operator.
        if (!(error_reporting() & $severity)) {
            return false;
        }

        write_log($logDir, 'WARNING', $message, [
            'severity' => $severity,
            'file' => $file,
            'line' => $line,
        ]);

        return true;
    });

    set_exception_handler(static function (Throwable $exception) use ($logDir, $viewsDir, $appName, $isProduction): void {
        write_log($logDir, 'ERROR', $exception->getMessage(), [
            'type' => $exception::class,
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
        ]);

        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=UTF-8');
        }

        // Render the friendly 500 view with no stack trace exposure.
        if (function_exists('render_view') && is_file($viewsDir . '/error_500.php')) {
            echo render_view($viewsDir, 'error_500', [
                'appName' => $appName,
                'pageTitle' => 'Something went wrong',
                'debugHint' => $isProduction ? '' : 'Check storage/logs/app.log for details.',
            ]);
            return;
        }

        echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Error</title></head>'
            . '<body><h1>Something went wrong</h1><p>Please try again shortly.</p></body></html>';
    });
}
