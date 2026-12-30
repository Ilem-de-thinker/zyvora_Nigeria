<?php
declare(strict_types=1);

/**
 * Purpose: Render the editorial marketing home page at GET /.
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Sends HTML response using app/views/home.php.
 * Security notes: Escapes all dynamic text via render_view esc() helper; reads pricing from config.
 * Uses: app/lib/text/prepare_plans_view.php, app/views/home.php.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $plans = prepare_plans_view((string) $settings['paths']['root']);

    $faqs = [
        [
            'question' => 'Do you take commission or handle customer payments?',
            'answer' => 'No. Zyvora has no cart, no buyer checkout, and no transaction commission. Customers tap through to your WhatsApp to order or enquire directly, and you keep 100% of every sale.',
        ],
        [
            'question' => 'What is the difference between a Store and a Business page?',
            'answer' => 'A Store is built for product sellers with a catalog, categories, prices, and WhatsApp order links. A Business page is built for service providers with service listings, a work portfolio, and an enquiry form.',
        ],
        [
            'question' => 'Can I use my Nigerian phone number and custom link?',
            'answer' => 'Yes. We validate and format Nigerian numbers automatically into 234 WhatsApp links, and you claim your own clean address at zyvora.com.ng/your-name during onboarding.',
        ],
        [
            'question' => 'How do subscriptions work?',
            'answer' => 'You can start free with no card required. Paid plans are billed monthly or yearly in Naira through Paystack, and you can upgrade or cancel whenever your business needs change.',
        ],
    ];

    echo render_view((string) $settings['paths']['views'], 'home', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Zyvora Nigeria — Get your business online in minutes',
        'plans' => $plans,
        'faqs' => $faqs,
        'flashes' => get_flash_message(),
    ]);
};
