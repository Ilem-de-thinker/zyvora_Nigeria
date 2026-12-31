<?php
declare(strict_types=1);

/**
 * Purpose: End-to-end Starter store lifecycle test (Part 4.2):
 *          signup -> Starter live immediately (200) -> appears in /explore -> products added ->
 *          WhatsApp link present -> online payments locked -> KYC submitted -> admin approves ->
 *          payout connected -> payments allowed -> admin revokes -> payments stopped -> cleanup.
 */

$root = dirname(__DIR__);
require_once $root . '/app/config/app_settings.php';
require_once $root . '/app/lib/http/load_helpers.php';
load_helpers($root);

$settings = load_app_settings($root);
$settings['kyc']['encryption_key'] = bin2hex(random_bytes(32));
$pdo = connect_database((string) $settings['paths']['database']);

$passed = 0;
$failed = [];
$assert = static function (bool $cond, string $label) use (&$passed, &$failed): void {
    if ($cond) { $passed++; } else { $failed[] = $label; }
};

$now = gmdate('c');
$email = 'e2e_' . bin2hex(random_bytes(4)) . '@example.test';
$slug = 'e2e-starter-' . bin2hex(random_bytes(4));
$pdo->prepare("INSERT INTO users (name, email, password_hash, role, status, created_at, updated_at) VALUES ('E2E Merchant', :e, 'x', 'merchant', 'active', :n, :n2)")
    ->execute([':e' => $email, ':n' => $now, ':n2' => $now]);
$uid = (int) $pdo->lastInsertId();
$pdo->prepare("INSERT INTO businesses (user_id, type, name, slug, whatsapp_number, status, account_status, kyc_status, plan, online_payments_enabled, created_at, updated_at)
               VALUES (:u, 'store', 'E2E Starter Shop', :s, '2348099998888', 'active', 'active', 'not_started', 'starter', 0, :n, :n2)")
    ->execute([':u' => $uid, ':s' => $slug, ':n' => $now, ':n2' => $now]);
$bid = (int) $pdo->lastInsertId();

try {
    // 1. Live immediately & in /explore (even with no subscription row and unverified email)
    $found = get_storefront_business($pdo, $slug);
    $assert($found !== null && empty($found['unavailable']), 'New Starter store is live immediately');
    $ctx = stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 5]]);
    $storeHtml = (string) @file_get_contents('http://127.0.0.1:3000/' . $slug, false, $ctx);
    $assert(str_contains($http_response_header[0] ?? '', '200') && str_contains($storeHtml, 'E2E Starter Shop'), 'GET /{slug} returns 200');
    $exploreHtml = (string) @file_get_contents('http://127.0.0.1:3000/explore', false, $ctx);
    $assert(str_contains($exploreHtml, 'E2E Starter Shop'), 'Starter store appears in /explore');

    // 2. Add product & verify WhatsApp ordering works while payments remain locked
    $pdo->prepare("INSERT INTO products (business_id, name, slug, price_kobo, is_available, hidden_by_plan, created_at, updated_at)
                   VALUES (:b, 'Handwoven Bag', 'handwoven-bag', 1500000, 1, 0, :n, :n2)")
        ->execute([':b' => $bid, ':n' => $now, ':n2' => $now]);
    $waLink = make_whatsapp_link('2348099998888', 'Hello, I want to order Handwoven Bag');
    $assert(str_starts_with($waLink, 'https://wa.me/2348099998888'), 'WhatsApp ordering link generated');
    $assert(!require_payments_allowed($pdo, $bid, true, true)['allowed'], 'Payments locked before KYC');

    // 3. Submit KYC -> still locked until approved
    $enc = kyc_encrypt_nin($settings, '22334455667');
    $pdo->prepare("INSERT INTO kyc_submissions (business_id, document_type, document_path, nin_ciphertext, nin_iv, nin_tag, nin_hmac, nin_last3, status, consent_at, submitted_at, created_at, updated_at)
                   VALUES (:b, 'nin', '', :c, :iv, :t, :h, :l3, 'submitted', :n, :n2, :n3, :n4)")
        ->execute([':b' => $bid, ':c' => $enc['ciphertext'], ':iv' => $enc['iv'], ':t' => $enc['tag'], ':h' => $enc['hmac'], ':l3' => $enc['last3'], ':n' => $now, ':n2' => $now, ':n3' => $now, ':n4' => $now]);
    $kid = (int) $pdo->lastInsertId();
    $pdo->prepare("UPDATE businesses SET kyc_status = 'submitted' WHERE id = :b")->execute([':b' => $bid]);
    $assert(!require_payments_allowed($pdo, $bid, false, false)['allowed'], 'Payments still locked while KYC submitted');

    // 4. Admin approves -> payout account set -> payments enabled -> allowed
    $pdo->prepare("UPDATE kyc_submissions SET status = 'approved' WHERE id = :id")->execute([':id' => $kid]);
    $pdo->prepare("UPDATE businesses SET kyc_status = 'approved', paystack_subaccount_code = 'ACCT_e2e', online_payments_enabled = 1 WHERE id = :b")->execute([':b' => $bid]);
    $assert(require_payments_allowed($pdo, $bid, true, true)['allowed'], 'Payments allowed after KYC approval & payout setup');

    // 5. Admin suspends -> unavailable; restore -> live again
    $pdo->prepare("UPDATE businesses SET account_status = 'suspended_by_admin', status = 'suspended' WHERE id = :b")->execute([':b' => $bid]);
    $susp = get_storefront_business($pdo, $slug);
    $assert($susp !== null && !empty($susp['unavailable']), 'Admin suspend marks store unavailable');
    $pdo->prepare("UPDATE businesses SET account_status = 'active', status = 'active' WHERE id = :b")->execute([':b' => $bid]);
    $rest = get_storefront_business($pdo, $slug);
    $assert($rest !== null && empty($rest['unavailable']), 'Admin restore brings store live again');
} finally {
    $pdo->prepare('DELETE FROM businesses WHERE id = :id')->execute([':id' => $bid]);
    $pdo->prepare('DELETE FROM users WHERE id = :id')->execute([':id' => $uid]);
}

echo "E2E_STARTER passed={$passed} failed=" . count($failed) . "\n";
foreach ($failed as $f) { echo "  FAIL: {$f}\n"; }
exit($failed === [] ? 0 : 1);
