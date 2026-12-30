<?php
declare(strict_types=1);

/**
 * Purpose: Encrypt, decrypt, hash (HMAC), validate, and mask Nigerian NIN values at rest.
 * Inputs: $settings (array) containing kyc.encryption_key (32 bytes via 64 hex chars or base64), NIN string.
 * Outputs: AES-256-GCM ciphertext/iv/tag, keyed HMAC-SHA256 for duplicate checks, and masked last-3 string.
 * Security notes: Fails loudly when KYC_ENCRYPTION_KEY is missing or wrong length. Uses HKDF to derive
 *                 separate encryption and HMAC subkeys. Never logs plaintext NIN.
 */

/**
 * Decode and validate the 32-byte KYC master key from settings / environment.
 *
 * @param array<string, mixed> $settings Application settings array.
 * @return string Raw 32-byte binary key.
 */
function kyc_get_master_key(array $settings): string
{
    $raw = trim((string) ($settings['kyc']['encryption_key'] ?? $_ENV['KYC_ENCRYPTION_KEY'] ?? getenv('KYC_ENCRYPTION_KEY') ?: ''));
    if ($raw === '') {
        throw new RuntimeException('KYC_ENCRYPTION_KEY is not configured. Set a 32-byte hex or base64 key in .env.');
    }

    $bin = false;
    if (preg_match('/^[a-fA-F0-9]{64}$/', $raw) === 1) {
        $bin = hex2bin($raw);
    } else {
        $decoded = base64_decode($raw, true);
        if (is_string($decoded) && strlen($decoded) === 32) {
            $bin = $decoded;
        }
    }

    if (!is_string($bin) || strlen($bin) !== 32) {
        throw new RuntimeException('KYC_ENCRYPTION_KEY must decode to exactly 32 bytes (64 hex chars or 32-byte base64).');
    }

    return $bin;
}

/**
 * Normalize and validate a Nigerian NIN (exactly 11 numeric digits).
 *
 * @param string $input Raw NIN input.
 * @return string|null Cleaned 11-digit NIN or null when invalid.
 */
function kyc_validate_nin_format(string $input): ?string
{
    $clean = preg_replace('/[\s\-]+/', '', trim($input)) ?? '';
    return preg_match('/^[0-9]{11}$/', $clean) === 1 ? $clean : null;
}

/**
 * Mask an 11-digit NIN so only the final 3 digits remain visible.
 *
 * @param string $last3 Last 3 digits or full NIN.
 * @return string
 */
function kyc_mask_nin(string $last3): string
{
    $digits = preg_replace('/\D+/', '', $last3) ?? '';
    $tail = strlen($digits) >= 3 ? substr($digits, -3) : $digits;
    return '••••••••' . str_pad($tail, 3, '•', STR_PAD_LEFT);
}

/**
 * Encrypt a validated 11-digit NIN using AES-256-GCM and return storage fields including keyed HMAC.
 *
 * @param array<string, mixed> $settings Application settings array.
 * @param string $nin Validated 11-digit NIN.
 * @return array{ciphertext: string, iv: string, tag: string, hmac: string, last3: string}
 */
function kyc_encrypt_nin(array $settings, string $nin): array
{
    $validated = kyc_validate_nin_format($nin);
    if ($validated === null) {
        throw new InvalidArgumentException('NIN must be exactly 11 digits.');
    }

    $master = kyc_get_master_key($settings);
    $encKey = hash_hkdf('sha256', $master, 32, 'zyvora-kyc-nin-enc-v1');
    $hmacKey = hash_hkdf('sha256', $master, 32, 'zyvora-kyc-nin-hmac-v1');

    $iv = random_bytes(12);
    $tag = '';
    $ciphertext = openssl_encrypt($validated, 'aes-256-gcm', $encKey, OPENSSL_RAW_DATA, $iv, $tag);
    if (!is_string($ciphertext) || strlen($tag) !== 16) {
        throw new RuntimeException('Failed to encrypt NIN.');
    }

    return [
        'ciphertext' => base64_encode($ciphertext),
        'iv' => base64_encode($iv),
        'tag' => base64_encode($tag),
        'hmac' => hash_hmac('sha256', $validated, $hmacKey),
        'last3' => substr($validated, -3),
    ];
}

/**
 * Decrypt a stored NIN ciphertext record for password-reauthenticated admin reveal only.
 *
 * @param array<string, mixed> $settings Application settings array.
 * @param string $ciphertextB64 Base64 ciphertext.
 * @param string $ivB64 Base64 12-byte GCM IV.
 * @param string $tagB64 Base64 16-byte GCM authentication tag.
 * @return string Plaintext 11-digit NIN.
 */
function kyc_decrypt_nin(array $settings, string $ciphertextB64, string $ivB64, string $tagB64): string
{
    $master = kyc_get_master_key($settings);
    $encKey = hash_hkdf('sha256', $master, 32, 'zyvora-kyc-nin-enc-v1');

    $ciphertext = base64_decode($ciphertextB64, true);
    $iv = base64_decode($ivB64, true);
    $tag = base64_decode($tagB64, true);
    if (!is_string($ciphertext) || !is_string($iv) || !is_string($tag) || strlen($iv) !== 12 || strlen($tag) !== 16) {
        throw new RuntimeException('Encrypted NIN payload is invalid or corrupted.');
    }

    $plain = openssl_decrypt($ciphertext, 'aes-256-gcm', $encKey, OPENSSL_RAW_DATA, $iv, $tag);
    if (!is_string($plain) || preg_match('/^[0-9]{11}$/', $plain) !== 1) {
        throw new RuntimeException('Could not decrypt NIN record.');
    }

    return $plain;
}

/**
 * Compute keyed HMAC-SHA256 for duplicate NIN detection without decrypting stored records.
 *
 * @param array<string, mixed> $settings Application settings array.
 * @param string $nin Validated 11-digit NIN.
 * @return string Hex HMAC digest.
 */
function kyc_hmac_nin(array $settings, string $nin): string
{
    $master = kyc_get_master_key($settings);
    $hmacKey = hash_hkdf('sha256', $master, 32, 'zyvora-kyc-nin-hmac-v1');
    return hash_hmac('sha256', $nin, $hmacKey);
}
