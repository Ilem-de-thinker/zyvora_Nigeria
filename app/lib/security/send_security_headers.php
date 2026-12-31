<?php
declare(strict_types=1);

/**
 * Purpose: Send baseline HTTP security headers on every response.
 * Inputs: $isProduction (bool) controls whether HSTS is enabled on HTTPS requests.
 * Outputs: Sends HTTP response headers if headers have not been sent yet.
 * Security notes: Restricts framing, MIME sniffing, referrer leakage, browser APIs, and resource origins via CSP.
 * Uses: None.
 */

/**
 * Emit Content-Security-Policy and standard hardening headers.
 *
 * @param bool $isProduction Enable Strict-Transport-Security when true and over HTTPS.
 * @return void
 */
function send_security_headers(bool $isProduction = true): void
{
    // Headers cannot be modified once output has already started.
    if (headers_sent()) {
        return;
    }

    // Scripts and styles come from self; Google Fonts is the only third-party origin, for typography.
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    $isPreview = str_starts_with($uri, '/dashboard/page/preview');

    $csp = implode('; ', [
        "default-src 'self'",
        "script-src 'self'",
        "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
        "img-src 'self' data: https:",
        "font-src 'self' https://fonts.gstatic.com",
        "connect-src 'self'",
        "worker-src 'self'",
        "manifest-src 'self'",
        "frame-ancestors " . ($isPreview ? "'self'" : "'none'"),
        "base-uri 'self'",
        "form-action 'self'",
        "object-src 'none'",
    ]);

    header('Content-Security-Policy: ' . $csp);
    header('X-Frame-Options: ' . ($isPreview ? 'SAMEORIGIN' : 'DENY'));
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');

    // Only emit HSTS on production HTTPS so local HTTP development stays accessible.
    $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    if ($isProduction && $isHttps) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}
