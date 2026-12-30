<?php
declare(strict_types=1);

/**
 * Purpose: Record an anonymous WhatsApp button click count at POST /{slug}/whatsapp-click.
 * Inputs: $params (['slug' => string]).
 * Outputs: HTTP 204 No Content.
 * Security notes: Stores zero buyer or order details—only increments an anonymous integer counter.
 * Uses: get_storefront_business, businesses table.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $found = get_public_business($pdo, (string) ($params['slug'] ?? ''));
    if ($found === null || $found['unavailable']) {
        http_response_code(204);
        return;
    }

    $bizId = (int) $found['business']['id'];
    $stmt = $pdo->prepare('UPDATE businesses SET whatsapp_clicks = whatsapp_clicks + 1 WHERE id = :id');
    $stmt->execute([':id' => $bizId]);
    track_daily_stat($pdo, $bizId, 'whatsapp_clicks');

    http_response_code(204);
};
