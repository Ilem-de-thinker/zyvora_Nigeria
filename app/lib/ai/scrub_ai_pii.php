<?php
declare(strict_types=1);

/**
 * Purpose: Strip phone numbers and email addresses from text before sending prompts to Groq.
 * Inputs: $text (string), $maxLen (int).
 * Outputs: Scrubbed, length-capped string safe for external inference.
 * Security notes: Prevents accidental leakage of customer or merchant PII to third-party APIs.
 * Uses: All app/lib/ai/* helpers.
 */

/**
 * Scrub Nigerian/international phone numbers and email addresses from free text.
 *
 * @param string $text Raw input text.
 * @param int $maxLen Maximum character length to retain.
 * @return string
 */
function scrub_ai_pii(string $text, int $maxLen = 1200): string
{
    $clean = preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', '[email-removed]', $text) ?? '';
    $clean = preg_replace('/(?:\+?234|0)[789][01]\d[\s\-]?\d{3}[\s\-]?\d{4}/', '[phone-removed]', $clean) ?? '';
    $clean = preg_replace('/\+?\d[\d\s\-()]{8,16}\d/', '[number-removed]', $clean) ?? '';
    return mb_substr(trim($clean), 0, $maxLen);
}
