<?php
declare(strict_types=1);

/**
 * Purpose: Build a WhatsApp deep link (https://wa.me/...) for Nigerian business phone numbers.
 * Inputs: $phone (string), $message (string) optional pre-filled message text.
 * Outputs: Valid WhatsApp deep link URL or empty string if phone digits are invalid.
 * Security notes: Strips non-digits and URL-encodes the message so links cannot break or inject schemes.
 * Uses: None.
 */

/**
 * Normalize a Nigerian phone number to international format and build a wa.me link.
 *
 * @param string $phone Merchant phone number (e.g., 08012345678, +2348012345678, 2348012345678).
 * @param string $message Optional pre-filled message text.
 * @return string
 */
function make_whatsapp_link(string $phone, string $message = ''): string
{
    // Remove spaces, dashes, plus signs, and any non-numeric characters.
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if ($digits === '') {
        return '';
    }

    // Convert common Nigerian local format (080..., 090..., 070..., 081...) to 234 prefix.
    if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
        $digits = '234' . substr($digits, 1);
    } elseif (strlen($digits) === 10 && !str_starts_with($digits, '234')) {
        $digits = '234' . $digits;
    }

    // Reject implausibly short or long international phone numbers.
    if (strlen($digits) < 10 || strlen($digits) > 15) {
        return '';
    }

    $url = 'https://wa.me/' . $digits;
    $trimmedMessage = trim($message);

    if ($trimmedMessage !== '') {
        $url .= '?text=' . rawurlencode($trimmedMessage);
    }

    return $url;
}
