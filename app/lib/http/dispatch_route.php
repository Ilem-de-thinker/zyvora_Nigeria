<?php
declare(strict_types=1);

/**
 * Purpose: Dispatch the current HTTP request using FastRoute and execute one matching action file.
 * Inputs: $basePath (string), $settings (array), $pdo (PDO).
 * Outputs: Sends action response or renders a friendly 404/405 page.
 * Security notes: Only executes static action paths returned by app/config/routes.php; decodes URI safely.
 * Uses: vendor/autoload.php (nikic/fast-route), app/config/routes.php, app/lib/http/render_view.php.
 */

use FastRoute\Dispatcher;
use function FastRoute\simpleDispatcher;

/**
 * Match the incoming HTTP method and path against the central route table and run one action.
 *
 * @param string $basePath Absolute path to the project root directory.
 * @param array<string, mixed> $settings Application settings array.
 * @param PDO $pdo Active SQLite PDO connection.
 * @return void
 */
function dispatch_route(string $basePath, array $settings, PDO $pdo): void
{
    $routeFactory = require $basePath . '/app/config/routes.php';
    $routes = $routeFactory($basePath);

    $dispatcher = simpleDispatcher(static function (FastRoute\RouteCollector $collector) use ($routes): void {
        foreach ($routes as [$method, $pattern, $actionFile]) {
            $collector->addRoute($method, $pattern, $actionFile);
        }
    });

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $rawUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $path = parse_url($rawUri, PHP_URL_PATH);
    $uri = rawurldecode(is_string($path) && $path !== '' ? $path : '/');

    // Normalize trailing slashes on non-root paths so /health/ matches /health cleanly.
    if ($uri !== '/' && str_ends_with($uri, '/')) {
        $uri = rtrim($uri, '/');
    }

    $result = $dispatcher->dispatch($method, $uri);
    $viewsDir = (string) $settings['paths']['views'];
    $appName = (string) $settings['app_name'];

    if ($result[0] === Dispatcher::FOUND) {
        $actionFile = (string) $result[1];
        $routeParams = is_array($result[2]) ? $result[2] : [];

        $action = require $actionFile;
        if (!is_callable($action)) {
            throw new RuntimeException('Action file must return a callable: ' . basename($actionFile));
        }

        $action($settings, $pdo, $routeParams);
        return;
    }

    // Return 405 with an Allow header when the URL exists under a different HTTP verb.
    if ($result[0] === Dispatcher::METHOD_NOT_ALLOWED) {
        http_response_code(405);
        header('Allow: ' . implode(', ', $result[1]));
        log_http_error((string) ($settings['paths']['logs'] ?? ''), 405, 'Method not allowed', [
            'allowed_methods' => implode(', ', $result[1]),
            'uri' => $uri,
        ]);
        echo render_view($viewsDir, 'error_404', [
            'appName' => $appName,
            'pageTitle' => 'Method not allowed',
            'errorHeading' => 'Method not allowed',
            'errorCode' => '405',
            'errorMessage' => 'That request method is not supported on this address.',
        ]);
        return;
    }

    log_http_error((string) ($settings['paths']['logs'] ?? ''), 404, 'Page not found', [
        'uri' => $uri,
    ]);
    http_response_code(404);
    echo render_view($viewsDir, 'error_404', [
        'appName' => $appName,
        'pageTitle' => 'Page not found',
        'errorHeading' => 'Page not found',
        'errorCode' => '404',
        'errorMessage' => 'The page you are looking for does not exist or may have moved.',
    ]);
}
