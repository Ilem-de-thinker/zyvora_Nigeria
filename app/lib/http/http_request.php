<?php
declare(strict_types=1);

/**
 * Purpose: Make outbound HTTP requests (e.g., Paystack, Groq) via Guzzle with strict timeouts.
 * Inputs: $method (string), $url (string), $options (array), $timeoutSeconds (float).
 * Outputs: Array with 'ok' (bool), 'status' (int), 'body' (string), 'json' (array|null), 'error' (string|null).
 * Security notes: Enforces TLS verification and timeouts; never logs request headers or bearer tokens.
 * Uses: vendor/autoload.php (guzzlehttp/guzzle).
 */

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Execute an HTTP call using Guzzle with explicit connect and total timeouts.
 *
 * @param string $method HTTP verb such as 'GET' or 'POST'.
 * @param string $url Target absolute HTTPS URL.
 * @param array<string, mixed> $options Guzzle request options (headers, json, query, etc.).
 * @param float $timeoutSeconds Maximum total request time in seconds.
 * @return array{ok: bool, status: int, body: string, json: array<string, mixed>|null, error: string|null}
 */
function http_request(
    string $method,
    string $url,
    array $options = [],
    float $timeoutSeconds = 15.0
): array {
    // Reject non-HTTP(S) schemes to prevent accidental local file or stream access.
    if (!preg_match('#^https?://#i', $url)) {
        return [
            'ok' => false,
            'status' => 0,
            'body' => '',
            'json' => null,
            'error' => 'Only HTTP and HTTPS URLs are allowed.',
        ];
    }

    $client = new Client([
        'timeout' => $timeoutSeconds,
        'connect_timeout' => 5.0,
        'http_errors' => false,
        'verify' => true,
    ]);

    try {
        $response = $client->request(strtoupper($method), $url, $options);
        $status = $response->getStatusCode();
        $body = (string) $response->getBody();
        $decoded = json_decode($body, true);

        return [
            'ok' => $status >= 200 && $status < 300,
            'status' => $status,
            'body' => $body,
            'json' => is_array($decoded) ? $decoded : null,
            'error' => null,
        ];
    } catch (GuzzleException $exception) {
        return [
            'ok' => false,
            'status' => 0,
            'body' => '',
            'json' => null,
            'error' => $exception->getMessage(),
        ];
    }
}
