<?php
declare(strict_types=1);

/**
 * Purpose: Send a JSON HTTP response with safe encoding and stop execution.
 * Inputs: $payload (array), $statusCode (int, default 200).
 * Outputs: Outputs UTF-8 JSON with Content-Type: application/json and exits.
 * Security notes: Uses JSON_HEX_* flags so payloads stay safe if embedded or mishandled by legacy browsers.
 * Uses: None.
 */

/**
 * Emit a JSON response body with the given HTTP status code.
 *
 * @param array<string, mixed> $payload Response data to encode.
 * @param int $statusCode HTTP status code.
 * @return never
 */
function json_response(array $payload, int $statusCode = 200): never
{
    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
    }

    $encoded = json_encode(
        $payload,
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
    );

    echo $encoded === false ? '{"error":"Encoding failure"}' : $encoded;
    exit;
}
