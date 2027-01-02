<?php
declare(strict_types=1);

/**
 * Purpose: Single source of truth for the Zyvora Nigeria brand identity in PHP.
 * Inputs: Environment variables loaded via load_env() (mirrors src/config/brand.ts).
 * Outputs: Associative array containing brand name, shortName, domain, tagline, support contacts, legal name, socials, themeColor.
 * Security notes: Contains zero secrets; reads non-secret overrides from environment variables only.
 * Uses: app/lib/security/load_env.php (must run before calling load_brand_config()).
 */

/**
 * Return the platform brand configuration array with env overrides.
 *
 * @return array<string, mixed>
 */
function load_brand_config(): array
{
    $get = static function (string $key, string $default = ''): string {
        $val = $_ENV[$key] ?? getenv($key);
        if ($val === false || $val === null) {
            return $default;
        }
        $trimmed = trim((string) $val);
        return $trimmed !== '' ? $trimmed : $default;
    };

    $domain = $get('BRAND_DOMAIN', 'zyvora.com.ng');
    $shortName = $get('APP_NAME', $get('BRAND_SHORT_NAME', 'Zyvora Nigeria'));

    return [
        'name' => $get('BRAND_NAME', 'Zyvora Nigeria'),
        'shortName' => $shortName,
        'domain' => $domain,
        'tagline' => $get('BRAND_TAGLINE', 'Built for Nigerian businesses that mean business.'),
        'supportEmail' => $get('SUPPORT_EMAIL', 'support@' . $domain),
        'supportWhatsApp' => $get('SUPPORT_WHATSAPP', ''),
        'noReplyEmail' => $get('MAIL_FROM_ADDRESS', 'noreply@' . $domain),
        'legalName' => $get('BRAND_LEGAL_NAME', 'Zyvora Nigeria Ltd'),
        'socialLinks' => [
            'instagram' => $get('BRAND_SOCIAL_INSTAGRAM', ''),
            'x' => $get('BRAND_SOCIAL_X', ''),
            'facebook' => $get('BRAND_SOCIAL_FACEBOOK', ''),
            'linkedin' => $get('BRAND_SOCIAL_LINKEDIN', ''),
        ],
        'themeColor' => $get('BRAND_THEME_COLOR', '#111827'),
        'slugExampleSubdomain' => static fn(string $slug = 'yourstore'): string => $slug . '.' . $domain,
        'slugExamplePath' => static fn(string $slug = 'yourstore'): string => $domain . '/' . $slug,
    ];
}
