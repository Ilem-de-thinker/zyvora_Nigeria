<?php
declare(strict_types=1);

/**
 * Purpose: Automated Part 2 marker injection proof test.
 *          Temporarily sets unique MARK_* strings in storefront_content_json and wording_json for a demo store
 *          and business, renders storefront/business views via curl, asserts markers appear, then restores originals.
 */

$root = dirname(__DIR__);
require_once $root . '/app/config/app_settings.php';
$settings = load_app_settings($root);
require_once $root . '/app/lib/database/connect_database.php';

$pdo = connect_database((string) $settings['paths']['database']);

$storeRow = $pdo->query("SELECT id, slug, plan, show_powered_by, storefront_content_json, wording_json FROM businesses WHERE type = 'store' AND slug = 'demo-store' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$bizRow = $pdo->query("SELECT id, slug, storefront_content_json, wording_json FROM businesses WHERE type = 'business' AND slug = 'demo-services' LIMIT 1")->fetch(PDO::FETCH_ASSOC);

if (!$storeRow || !$bizRow) {
    fwrite(STDERR, "Demo store or business not found.\n");
    exit(1);
}

$origStoreContent = $storeRow['storefront_content_json'];
$origStoreWording = $storeRow['wording_json'];
$origStorePlan = $storeRow['plan'];
$origStorePoweredBy = $storeRow['show_powered_by'];
$origBizContent = $bizRow['storefront_content_json'];
$origBizWording = $bizRow['wording_json'];

$storeMarkers = [
    'utility_text' => 'MARK_SF_UTILITY',
    'nav_products_label' => 'MARK_SF_NAV_PROD',
    'nav_deals_label' => 'MARK_SF_NAV_DEALS',
    'nav_about_label' => 'MARK_SF_NAV_ABOUT',
    'nav_contact_label' => 'MARK_SF_NAV_CONTACT',
    'footer_col_1_title' => 'MARK_SF_FOOT_1',
    'footer_col_2_title' => 'MARK_SF_FOOT_2',
    'footer_col_3_title' => 'MARK_SF_FOOT_3',
    'footer_whatsapp_cta' => 'MARK_SF_FOOT_WA',
    'hmb_name' => 'MARK_SF_HMB_NAME',
    'hmb_greeting' => 'MARK_SF_HMB_GREET',
    'hmb_quick_1' => 'MARK_SF_HMB_Q1',
    'categories_heading' => 'MARK_SF_CAT_HEAD',
    'featured_eyebrow' => 'MARK_SF_FEAT_EYE',
    'gift_heading' => 'MARK_SF_GIFT_HEAD',
    'trust_1_title' => 'MARK_SF_TRUST_1',
    'story_heading' => 'MARK_SF_STORY_HEAD',
];
$storeWordingMarkers = [
    'search_button' => 'MARK_W_SEARCH',
    'orders' => 'MARK_W_ORDERS',
    'proceed_checkout' => 'MARK_W_CHECKOUT',
    'report_store' => 'MARK_W_REPORT',
];

$bizMarkers = [
    'biz_book_cta' => 'MARK_BIZ_BOOK',
    'biz_explore_cta' => 'MARK_BIZ_EXPLORE',
    'biz_enquiry_heading' => 'MARK_BIZ_ENQ_HEAD',
    'biz_enquiry_cta' => 'MARK_BIZ_ENQ_CTA',
    'footer_whatsapp_cta' => 'MARK_BIZ_FOOT_WA',
];
$bizWordingMarkers = [
    'book_now' => 'MARK_BW_BOOK',
    'report_business' => 'MARK_BW_REPORT',
];

$failed = [];
$passed = 0;

try {
    $pdo->prepare('UPDATE businesses SET storefront_content_json = :c, wording_json = :w WHERE id = :id')
        ->execute([':c' => json_encode($storeMarkers), ':w' => json_encode($storeWordingMarkers), ':id' => $storeRow['id']]);
    $pdo->prepare('UPDATE businesses SET storefront_content_json = :c, wording_json = :w WHERE id = :id')
        ->execute([':c' => json_encode($bizMarkers), ':w' => json_encode($bizWordingMarkers), ':id' => $bizRow['id']]);

    $storeHtml = @file_get_contents('http://127.0.0.1:3000/' . $storeRow['slug']);
    if ($storeHtml === false || $storeHtml === '') {
        $failed[] = 'FETCH /' . $storeRow['slug'] . ' failed';
    } else {
        foreach (array_merge($storeMarkers, $storeWordingMarkers) as $k => $mark) {
            if (str_contains($storeHtml, $mark)) {
                $passed++;
            } else {
                $failed[] = "STORE missing {$k} ({$mark})";
            }
        }
    }

    $bizHtml = @file_get_contents('http://127.0.0.1:3000/' . $bizRow['slug']);
    if ($bizHtml === false || $bizHtml === '') {
        $failed[] = 'FETCH /' . $bizRow['slug'] . ' failed';
    } else {
        foreach (array_merge($bizMarkers, $bizWordingMarkers) as $k => $mark) {
            if (str_contains($bizHtml, $mark)) {
                $passed++;
            } else {
                $failed[] = "BIZ missing {$k} ({$mark})";
            }
        }
    }

    // Check Powered by Zyvora appears on Starter store
    if (is_string($storeHtml)) {
        $pdo->prepare("UPDATE businesses SET plan = 'starter', show_powered_by = 0 WHERE id = :id")->execute([':id' => $storeRow['id']]);
        $starterHtml = @file_get_contents('http://127.0.0.1:3000/' . $storeRow['slug']);
        if (is_string($starterHtml) && str_contains($starterHtml, 'Powered by')) {
            $passed++;
        } else {
            $failed[] = 'POWERED_BY missing on Starter even when show_powered_by=0';
        }
        // Paid plan with show_powered_by=0 hides it
        $pdo->prepare("UPDATE businesses SET plan = 'pro', show_powered_by = 0 WHERE id = :id")->execute([':id' => $storeRow['id']]);
        $proHtml = @file_get_contents('http://127.0.0.1:3000/' . $storeRow['slug']);
        if (is_string($proHtml) && !str_contains($proHtml, 'sf-powered-by')) {
            $passed++;
        } else {
            $failed[] = 'POWERED_BY still shown on Pro when show_powered_by=0';
        }
        $pdo->prepare("UPDATE businesses SET plan = 'starter', show_powered_by = 1 WHERE id = :id")->execute([':id' => $storeRow['id']]);
    }
} finally {
    $pdo->prepare('UPDATE businesses SET plan = :p, show_powered_by = :pb, storefront_content_json = :c, wording_json = :w WHERE id = :id')
        ->execute([':p' => $origStorePlan, ':pb' => $origStorePoweredBy, ':c' => $origStoreContent, ':w' => $origStoreWording, ':id' => $storeRow['id']]);
    $pdo->prepare('UPDATE businesses SET storefront_content_json = :c, wording_json = :w WHERE id = :id')
        ->execute([':c' => $origBizContent, ':w' => $origBizWording, ':id' => $bizRow['id']]);
}

echo "PART2_MARKERS passed={$passed} failed=" . count($failed) . "\n";
foreach ($failed as $f) {
    echo "  FAIL: {$f}\n";
}
exit($failed === [] ? 0 : 1);
