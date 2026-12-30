<?php
declare(strict_types=1);

/**
 * Purpose: Check whether Groq AI features are enabled based on GROQ_API_KEY configuration.
 * Inputs: $settings (array) runtime settings loaded by load_app_settings().
 * Outputs: True only when GROQ_API_KEY is non-empty.
 * Security notes: Never exposes or returns the actual key value to views or clients.
 * Uses: app/config/app_settings.php.
 */

/**
 * Return true when a Groq API key is configured server-side.
 *
 * @param array<string, mixed> $settings Application settings array.
 * @return bool
 */
function is_ai_enabled(array $settings): bool
{
    return trim((string) ($settings['groq']['api_key'] ?? '')) !== '';
}
