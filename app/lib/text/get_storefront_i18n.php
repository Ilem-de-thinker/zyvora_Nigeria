<?php
declare(strict_types=1);

/**
 * Purpose: Provide lightweight storefront UI label translations for the header language switcher and wording defaults.
 * Inputs: $lang (string) language code ('en', 'pcm', 'yo', 'ig', 'ha', 'fr').
 * Outputs: Associative array of safe escaped-on-render UI strings.
 * Security notes: Static read-only strings only; falls back cleanly to English.
 * Uses: Storefront shell, cards, product/service detail, checkout, and footer.
 */

/**
 * Resolve active storefront language from query parameter or session cookie.
 *
 * @param array<int, string>|null $allowed Allowed codes configured by merchant.
 * @return string
 */
function get_active_storefront_lang(?array $allowed = null): string
{
    $valid = $allowed && $allowed !== [] ? $allowed : ['en', 'pcm', 'yo', 'fr'];
    $req = strtolower(trim((string) ($_GET['lang'] ?? '')));
    if ($req !== '' && in_array($req, $valid, true)) {
        $_SESSION['sf_lang'] = $req;
        return $req;
    }
    $sess = strtolower(trim((string) ($_SESSION['sf_lang'] ?? 'en')));
    return in_array($sess, $valid, true) ? $sess : 'en';
}

/**
 * Resolve active storefront language using merchant businesses.languages_json and optional query override.
 *
 * @param array<string, mixed> $business Merchant row.
 * @param string|null $override Optional explicit language code.
 * @return string
 */
function resolve_storefront_lang(array $business, ?string $override = null): string
{
    $allowed = json_decode((string) ($business['languages_json'] ?? '[]'), true);
    $valid = is_array($allowed) && $allowed !== [] ? array_values(array_map('strval', $allowed)) : ['en', 'pcm', 'yo', 'fr'];
    $defaultLang = trim((string) ($business['default_language'] ?? 'en'));
    $req = strtolower(trim((string) ($override ?? $_GET['lang'] ?? '')));
    if ($req !== '' && in_array($req, $valid, true)) {
        $_SESSION['sf_lang'] = $req;
        return $req;
    }
    if (!empty($_SESSION['sf_lang']) && in_array((string) $_SESSION['sf_lang'], $valid, true)) {
        return (string) $_SESSION['sf_lang'];
    }
    return in_array($defaultLang, $valid, true) ? $defaultLang : get_active_storefront_lang($valid);
}

/**
 * Return storefront UI labels for the selected language code.
 *
 * @param string $lang Language code.
 * @return array<string, string>
 */
function get_storefront_i18n(string $lang): array
{
    $base = [
        'search_placeholder' => 'Search products, brands, or styles...',
        'search_button' => 'Search',
        'all_categories' => 'All',
        'orders' => 'Orders',
        'wishlist' => 'Saved',
        'basket' => 'Basket',
        'help_me_buy' => 'Help me buy',
        'add_to_basket' => 'Add to basket',
        'buy_now' => 'Buy now',
        'order_on_whatsapp' => 'Order on WhatsApp',
        'book_now' => 'Book now',
        'quick_view' => 'Quick view',
        'select_options' => 'Select options',
        'notify_me' => 'Notify me',
        'sold_out' => 'Sold out',
        'new_badge' => 'New',
        'view_all' => 'View all',
        'categories' => 'Categories',
        'home' => 'Home',
        'search' => 'Search',
        'back_to_top' => 'Back to top',
        'need_help' => 'Need help?',
        'free_delivery' => 'Free delivery',
        'delivery_returns' => 'Delivery & returns',
        'faq' => 'FAQ',
        'policies' => 'Store policies',
        'support' => 'Support',
        'report_store' => 'Report this store',
        'report_business' => 'Report this business',
        'proceed_checkout' => 'Proceed to checkout',
        'view_basket' => 'View full basket',
        'track_order' => 'Track an order',
        'shop_all' => 'Shop all',
        'about' => 'About',
        'contact' => 'Contact',
        'skip_to_content' => 'Skip to content',
    ];

    $overrides = match ($lang) {
        'pcm' => [
            'search_placeholder' => 'Find wetin you dey look for...',
            'orders' => 'My Orders',
            'wishlist' => 'Save list',
            'help_me_buy' => 'Help me pick',
            'add_to_basket' => 'Put for bag',
            'view_all' => 'See all',
            'need_help' => 'You need help?',
        ],
        'yo' => [
            'search_placeholder' => 'Wa awon oja ti o fe...',
            'orders' => 'Awon ase',
            'wishlist' => 'Ti fipamo',
            'basket' => 'Agbon',
            'help_me_buy' => 'Ran mi lowo',
            'add_to_basket' => 'Fi si agbon',
            'view_all' => 'Wo gbogbo re',
            'home' => 'Ile',
        ],
        'fr' => [
            'search_placeholder' => 'Rechercher des produits ou marques...',
            'search_button' => 'Chercher',
            'all_categories' => 'Tout',
            'orders' => 'Commandes',
            'wishlist' => 'Favoris',
            'basket' => 'Panier',
            'help_me_buy' => 'Aide achat',
            'add_to_basket' => 'Ajouter',
            'buy_now' => 'Acheter',
            'select_options' => 'Choisir',
            'view_all' => 'Tout voir',
            'categories' => 'Catégories',
            'home' => 'Accueil',
            'search' => 'Chercher',
            'back_to_top' => 'Haut de page',
            'need_help' => 'Besoin d’aide ?',
        ],
        default => [],
    };

    return array_merge($base, $overrides);
}
