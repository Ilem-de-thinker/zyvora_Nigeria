<?php
declare(strict_types=1);

/**
 * Purpose: Pure PHP RFC 6238 TOTP (6-digit time-based codes) for optional admin 2FA using built-in crypto only.
 * Inputs: Base32 secret strings and 6-digit user codes.
 * Outputs: Secret generator, otpauth URI builder, and constant-time verifier.
 * Security notes: Uses random_bytes() and hash_hmac('sha1') + hash_equals() to prevent timing leaks; zero external packages.
 * Uses: PHP standard library only.
 */

/**
 * Generate a 160-bit Base32-encoded TOTP secret key.
 *
 * @return string
 */
function generate_totp_secret(): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bytes = random_bytes(20);
    $binary = '';
    for ($i = 0, $len = strlen($bytes); $i < $len; $i++) {
        $binary .= str_pad(decbin(ord($bytes[$i])), 8, '0', STR_PAD_LEFT);
    }
    $secret = '';
    for ($i = 0, $len = strlen($binary); $i < $len; $i += 5) {
        $chunk = str_pad(substr($binary, $i, 5), 5, '0', STR_PAD_RIGHT);
        $secret .= $alphabet[bindec($chunk)];
    }
    return $secret;
}

/**
 * Decode a Base32 string into raw binary bytes.
 *
 * @param string $base32 Base32 secret string.
 * @return string
 */
function decode_base32_secret(string $base32): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $clean = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $base32) ?? '');
    $binary = '';
    for ($i = 0, $len = strlen($clean); $i < $len; $i++) {
        $pos = strpos($alphabet, $clean[$i]);
        if ($pos === false) {
            return '';
        }
        $binary .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
    }
    $bytes = '';
    for ($i = 0, $len = strlen($binary); $i + 8 <= $len; $i += 8) {
        $bytes .= chr((int) bindec(substr($binary, $i, 8)));
    }
    return $bytes;
}

/**
 * Compute a 6-digit RFC 6238 TOTP code for a given time step counter.
 *
 * @param string $secret Base32 secret.
 * @param int|null $timeSlice Optional 30-second time slice (defaults to current time).
 * @return string
 */
function compute_totp_code(string $secret, ?int $timeSlice = null): string
{
    $key = decode_base32_secret($secret);
    if ($key === '') {
        return '';
    }
    $slice = $timeSlice ?? (int) floor(time() / 30);
    $counter = pack('N*', 0) . pack('N*', $slice);
    $hash = hash_hmac('sha1', $counter, $key, true);
    $offset = ord($hash[strlen($hash) - 1]) & 0x0F;
    $value = (
        ((ord($hash[$offset]) & 0x7F) << 24)
        | ((ord($hash[$offset + 1]) & 0xFF) << 16)
        | ((ord($hash[$offset + 2]) & 0xFF) << 8)
        | (ord($hash[$offset + 3]) & 0xFF)
    ) % 1000000;

    return str_pad((string) $value, 6, '0', STR_PAD_LEFT);
}

/**
 * Verify a 6-digit TOTP code allowing ±1 time window (30s drift tolerance).
 *
 * @param string $secret Base32 secret.
 * @param string $code Submitted 6-digit code.
 * @return bool
 */
function verify_totp_code(string $secret, string $code): bool
{
    $clean = trim($code);
    if (preg_match('/^\d{6}$/', $clean) !== 1) {
        return false;
    }
    $currentSlice = (int) floor(time() / 30);
    for ($delta = -1; $delta <= 1; $delta++) {
        $expected = compute_totp_code($secret, $currentSlice + $delta);
        if ($expected !== '' && hash_equals($expected, $clean)) {
            return true;
        }
    }
    return false;
}
