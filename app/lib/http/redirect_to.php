<?php
declare(strict_types=1);

/**
 * Purpose: Send an HTTP redirect response and terminate script execution.
 * Inputs: $url (string) target path or URL; $statusCode (int) HTTP redirect code (default 302).
 * Outputs: Sends Location header and exits.
 * Security notes: Rejects CR/LF characters and blocks external open redirects unless explicitly allowed.
 * Uses: None.
 */

/**
 * Redirect the browser to a safe local path (or an explicitly allowed URL).
 *
 * @param string $url Destination path starting with '/' or full URL when $allowExternal is true.
 * @param int $statusCode Redirect status code (301, 302, 303, 307, or 308).
 * @param bool $allowExternal Permit redirecting to http/https URLs outside this host.
 * @return never
 */
function redirect_to(string $url, int $statusCode = 302, bool $allowExternal = false): never
{
    // Strip control characters to avoid header injection.
    $cleanUrl = str_replace(["\r", "\n"], '', trim($url));

    // Default to home if an external or protocol-relative URL is supplied unexpectedly.
    if (!$allowExternal) {
        if ($cleanUrl === '' || !str_starts_with($cleanUrl, '/') || str_starts_with($cleanUrl, '//')) {
            $cleanUrl = '/';
        }
    } elseif (!preg_match('#^https?://#i', $cleanUrl)) {
        $cleanUrl = '/';
    }

    http_response_code($statusCode);
    header('Location: ' . $cleanUrl);
    exit;
}
