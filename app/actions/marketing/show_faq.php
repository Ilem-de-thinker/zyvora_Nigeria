<?php
declare(strict_types=1);

/**
 * Purpose: Render the FAQ page at GET /faq.
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Renders app/views/page_faq.php.
 * Security notes: Static read-only view; escapes values via $this->esc().
 * Uses: render_view, app/views/page_faq.php.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $faqs = [
        [
            'question' => 'Does Zyvora Nigeria process customer payments or hold my money?',
            'answer' => 'No. Buyers pay you directly through whatever method you agree on WhatsApp. Zyvora Nigeria only bills merchants for optional paid subscription plans through Paystack.',
        ],
        [
            'question' => 'How quickly can I get page editor live?',
            'answer' => 'Most merchants pick a type, claim a slug, add their WhatsApp number, and choose brand colours in under three minutes.',
        ],
        [
            'question' => 'Can I switch between Store and Business later?',
            'answer' => 'Contact support if your business model changes and we can help migrate your page without losing your link.',
        ],
        [
            'question' => 'Do I need to install anything or buy hosting?',
            'answer' => 'No. Your public page is hosted automatically at zyvora.com.ng/your-slug with mobile-friendly styling out of the box.',
        ],
        [
            'question' => 'What happens if I cancel a paid plan?',
            'answer' => 'Your page remains active until the end of the billing period you paid for. After that, you can keep using Starter features without losing your account.',
        ],
        [
            'question' => 'How do Nigerian phone numbers work with WhatsApp?',
            'answer' => 'Enter 080..., +234..., or 234... during setup. We validate and normalize it to 234 format so every WhatsApp button works smoothly on Android and iPhone.',
        ],
    ];

    echo render_view((string) $settings['paths']['views'], 'page_faq', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'FAQ — Zyvora NG',
        'faqs' => $faqs,
    ]);
};
