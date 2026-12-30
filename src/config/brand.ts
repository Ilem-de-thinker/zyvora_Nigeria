/**
 * Single source of truth for the Zyvora Nigeria brand identity.
 * Values can be overridden via environment variables without editing templates or logic.
 */

export interface BrandConfig {
  name: string;
  shortName: string;
  domain: string;
  tagline: string;
  supportEmail: string;
  supportWhatsApp: string;
  legalName: string;
  socialLinks: {
    instagram: string;
    x: string;
    facebook: string;
    linkedin: string;
  };
  themeColor: string;
}

const env = typeof process !== 'undefined' && process.env ? process.env : {};

export const brand: BrandConfig = {
  name: env.BRAND_NAME || 'Zyvora Nigeria',
  shortName: env.APP_NAME || env.BRAND_SHORT_NAME || 'Zyvora NG',
  domain: env.BRAND_DOMAIN || 'zyvora.com.ng',
  tagline: env.BRAND_TAGLINE || 'Built for Nigerian businesses that mean business.',
  supportEmail: env.SUPPORT_EMAIL || 'support@zyvora.com.ng',
  supportWhatsApp: env.SUPPORT_WHATSAPP || '',
  legalName: env.BRAND_LEGAL_NAME || 'Zyvora Nigeria Ltd (placeholder — update with CAC legal name)',
  socialLinks: {
    instagram: env.BRAND_SOCIAL_INSTAGRAM || '',
    x: env.BRAND_SOCIAL_X || '',
    facebook: env.BRAND_SOCIAL_FACEBOOK || '',
    linkedin: env.BRAND_SOCIAL_LINKEDIN || '',
  },
  themeColor: env.BRAND_THEME_COLOR || '#111827',
};

export function getMerchantSubdomainExample(slug = 'yourstore'): string {
  return `${slug}.${brand.domain}`;
}

export function getMerchantPathExample(slug = 'yourstore'): string {
  return `${brand.domain}/${slug}`;
}
