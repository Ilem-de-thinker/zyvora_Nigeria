<?php
declare(strict_types=1);

/**
 * Purpose: Thin JSON API wrapper around http_request() for external integrations (Paystack, etc.).
 * Inputs: $method (string), $url (string), $payload (array|null), $headers (array), $timeoutSeconds (float).
 * Outputs: Array ['ok' => bool, 'status' => int, 'json' => array|null, 'body' => string, 'error' => string|null].
 * Security notes: Enforces HTTPS/timeouts via http_request() and never logs bearer tokens or secret keys.
 * Uses: app/lib/http/http_request.php.
 */

/**
 * Perform an outbound JSON API call with explicit timeout and TLS verification.
 *
 * @param string $method HTTP method such as 'GET' or 'POST'.
 * @param string $url Target HTTPS endpoint URL.
 * @param array<string, mixed>|null $payload Optional JSON body for POST/PUT requests.
 * @param array<string, string> $headers Optional HTTP headers (e.g. Authorization bearer token).
 * @param float $timeoutSeconds Maximum total wait time in seconds.
 * @return array{ok: bool, status: int, body: string, json: array<string, mixed>|null, error: string|null}
 */
function call_api(
    string $method,
    string $url,
    ?array $payload = null,
    array $headers = [],
    float $timeoutSeconds = 15.0
): array {
    $options = [
        'headers' => array_merge([
            'Accept' => 'application/json',
        ], $headers),
    ];

    if ($payload !== null) {
        $options['json'] = $payload;
    }

    return http_request($method, $url, $options, $timeoutSeconds);
}
