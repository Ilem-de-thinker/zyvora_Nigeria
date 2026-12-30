<?php
declare(strict_types=1);

/**
 * Purpose: Provide the reserved slug list that merchants cannot claim for /{slug} pages.
 * Inputs: None.
 * Outputs: Indexed array of lowercase reserved URL slugs.
 * Security notes: Prevents route shadowing, phishing on system paths, and collisions with static directories.
 * Uses: app/lib/text/make_slug.php.
 */

return [
    'about',
    'admin',
    'api',
    'app',
    'assets',
    'billing',
    'blog',
    'contact',
    'dashboard',
    'directory',
    'docs',
    'enquiries',
    'explore',
    'favicon.ico',
    'forgot-password',
    'health',
    'help',
    'home',
    'index',
    'kyc',
    'legal',
    'login',
    'logout',
    'zyvora',
    'onboarding',
    'portfolio',
    'pricing',
    'privacy',
    'products',
    'register',
    'reset-password',
    'robots.txt',
    'services',
    'settings',
    'sitemap.xml',
    'static',
    'storage',
    'support',
    'terms',
    'uploads',
    'vendor',
    'webhook',
    'webhooks',
    'www',
];
