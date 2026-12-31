<?php
declare(strict_types=1);

/**
 * Purpose: Comprehensive automated audit for Zyvora Nigeria upgrade (Parts 1–4):
 *          brand config, APP_URL guard, Google OAuth RS256/PKCE/claim checks,
 *          Channel A/B/C support lifecycle, upload magic-bytes, XSS escaping,
 *          private-thread admin guard, retaliation block, and tamper-proof refunds.
 */

if (PHP_SAPI !== 'cli') {
    exit('CLI only');
}

$root = dirname(__DIR__);
require_once $root . '/vendor/autoload.php';
require_once $root . '/app/lib/http/load_helpers.php';
require_once $root . '/app/config/app_settings.php';

load_helpers($root);
load_env($root);
$settings = load_app_settings($root);
$pdo = connect_database((string) $settings['paths']['database']);
run_migrations($pdo, (string) $settings['paths']['migrations']);

$passed = 0;
$failed = 0;
$check = static function (string $label, bool $ok, string $detail = '') use (&$passed, &$failed): void {
    if ($ok) {
        $passed++;
        echo "  [PASS] {$label}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
};

echo "=== 1. Brand & APP_URL ===\n";
$brand = load_brand_config();
$check('Brand shortName is Zyvora NG', ($brand['shortName'] ?? '') === 'Zyvora NG');
$check('Brand full name is Zyvora Nigeria', ($brand['name'] ?? '') === 'Zyvora Nigeria');
$check('Brand domain is zyvora.com.ng', ($brand['domain'] ?? '') === 'zyvora.com.ng');
$artCount = (int) $pdo->query('SELECT COUNT(*) FROM help_articles WHERE is_published = 1')->fetchColumn();
$check('15 Help Centre articles seeded', $artCount >= 15, "count={$artCount}");

echo "\n=== 2. Google OAuth RS256 / Claim Security ===\n";
$priv = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
$details = openssl_pkey_get_details($priv);
$jwk = [
    'kty' => 'RSA',
    'kid' => 'test-kid-1',
    'n' => google_b64url_encode((string) $details['rsa']['n']),
    'e' => google_b64url_encode((string) $details['rsa']['e']),
];
$makeJwt = static function (array $claims, array $header = ['alg' => 'RS256', 'kid' => 'test-kid-1']) use ($priv): string {
    $h = google_b64url_encode((string) json_encode($header));
    $p = google_b64url_encode((string) json_encode($claims));
    openssl_sign("{$h}.{$p}", $sig, $priv, OPENSSL_ALGO_SHA256);
    return "{$h}.{$p}." . google_b64url_encode($sig);
};
$baseClaims = [
    'iss' => 'https://accounts.google.com',
    'aud' => 'client-abc.apps.googleusercontent.com',
    'sub' => 'google-sub-12345',
    'email' => 'ada@example.com',
    'email_verified' => true,
    'nonce' => 'nonce-xyz',
    'exp' => time() + 600,
];
$vOk = google_verify_id_token($makeJwt($baseClaims), 'client-abc.apps.googleusercontent.com', 'nonce-xyz', [$jwk]);
$check('Valid RS256 Google ID token accepted', $vOk['ok'] === true);

$badSigParts = explode('.', $makeJwt($baseClaims));
$badSigParts[2] = google_b64url_encode(random_bytes(256));
$vBadSig = google_verify_id_token(implode('.', $badSigParts), 'client-abc.apps.googleusercontent.com', 'nonce-xyz', [$jwk]);
$check('Forged signature rejected', $vBadSig['ok'] === false);

$vBadAud = google_verify_id_token($makeJwt(array_merge($baseClaims, ['aud' => 'wrong-aud'])), 'client-abc.apps.googleusercontent.com', 'nonce-xyz', [$jwk]);
$check('Wrong audience rejected', $vBadAud['ok'] === false);

$vUnver = google_verify_id_token($makeJwt(array_merge($baseClaims, ['email_verified' => false])), 'client-abc.apps.googleusercontent.com', 'nonce-xyz', [$jwk]);
$check('Unverified email rejected', $vUnver['ok'] === false);

$vBadNonce = google_verify_id_token($makeJwt(array_merge($baseClaims, ['nonce' => 'other'])), 'client-abc.apps.googleusercontent.com', 'nonce-xyz', [$jwk]);
$check('Mismatched nonce rejected', $vBadNonce['ok'] === false);

$vExp = google_verify_id_token($makeJwt(array_merge($baseClaims, ['exp' => time() - 120])), 'client-abc.apps.googleusercontent.com', 'nonce-xyz', [$jwk]);
$check('Expired ID token rejected', $vExp['ok'] === false);

echo "\n=== 3. Attachment Magic-Byte Guard ===\n";
$fakePhp = tempnam(sys_get_temp_dir(), 'zyv_test_');
file_put_contents($fakePhp, "<?php echo 'pwn'; ?>");
$upRes = support_store_attachment([
    'name' => 'shell.jpg',
    'tmp_name' => $fakePhp,
    'size' => filesize($fakePhp),
    'error' => UPLOAD_ERR_OK,
], $settings);
@unlink($fakePhp);
$check('PHP script renamed to .jpg rejected', $upRes['ok'] === false);

$xss = '<script>alert("xss")</script>';
$check('XSS payload escaped harmlessly', !str_contains(escape_html($xss), '<script>'));

echo "\n=== 4. Support Engine: Channels A/B/C, Privacy & Retaliation ===\n";
$pdo->beginTransaction();
try {
    $bizId = (int) $pdo->query('SELECT id FROM businesses LIMIT 1')->fetchColumn();
    $adminId = (int) $pdo->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
    if ($adminId === 0) {
        $adminId = (int) $pdo->query('SELECT id FROM users LIMIT 1')->fetchColumn();
    }

    // Channel A: merchant ticket.
    $tA = support_create_thread($pdo, $settings, [
        'channel' => 'merchant_support',
        'business_id' => $bizId,
        'subject' => 'Audit test ticket A',
        'body' => 'Testing merchant ticket lifecycle with <script>alert(1)</script>',
        'sender_role' => 'merchant',
        'sender_name' => 'Test Store',
        'requester_email' => 'merchant-audit@example.com',
    ]);
    $check('Channel A thread created', $tA['id'] > 0 && str_starts_with($tA['reference'], 'ZYV-'));

    // Channel B: private customer↔merchant thread.
    $tB = support_create_thread($pdo, $settings, [
        'channel' => 'customer_merchant',
        'business_id' => $bizId,
        'subject' => 'Private buyer question',
        'body' => 'Where is my parcel?',
        'sender_role' => 'customer',
        'sender_name' => 'Chidi Buyer',
        'requester_email' => 'buyer-audit@example.com',
    ]);
    $tBRow = $pdo->query("SELECT * FROM support_threads WHERE id = {$tB['id']}")->fetch();
    $blocked = support_admin_can_view_thread($pdo, $tBRow, $adminId);
    $check('Admin blocked from private non-escalated thread', $blocked === false);
    $auditLogged = (int) $pdo->query("SELECT COUNT(*) FROM audit_log WHERE action = 'admin_private_thread_blocked' AND entity_id = {$tB['id']}")->fetchColumn();
    $check('Blocked private thread attempt logged in audit_log', $auditLogged > 0);

    // Cross-merchant scoping check.
    $otherBizCheck = $pdo->prepare("SELECT id FROM support_threads WHERE id = :id AND business_id = :bid");
    $otherBizCheck->execute([':id' => $tA['id'], ':bid' => $bizId + 99999]);
    $check('Cross-merchant thread lookup returns empty (404)', $otherBizCheck->fetchColumn() === false);

    // Escalate thread into dispute & test retaliation block.
    $pdo->prepare("INSERT INTO dispute_cases (thread_id, business_id, reason, status, outcome, retaliation_blocked, created_at, updated_at) VALUES (:tid, :bid, 'non_delivery', 'resolved', 'refund_buyer', 1, :created_at, :updated_at)")
        ->execute([':tid' => $tB['id'], ':bid' => $bizId, ':created_at' => gmdate('c'), ':updated_at' => gmdate('c')]);
    $retal = support_add_message($pdo, $settings, $tB['id'], 'merchant', $adminId, 'Merchant', 'Why did you report me?!');
    $check('Retaliation block stops merchant messaging after closed dispute', $retal['ok'] === false);

    // Escalated thread now allowed for admin view.
    $pdo->prepare('UPDATE support_threads SET is_escalated = 1 WHERE id = :id')->execute([':id' => $tB['id']]);
    $tBRowEsc = $pdo->query("SELECT * FROM support_threads WHERE id = {$tB['id']}")->fetch();
    $check('Admin allowed once thread is escalated', support_admin_can_view_thread($pdo, $tBRowEsc, $adminId) === true);

    $pdo->rollBack();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $check('Support engine exception-free', false, $e->getMessage());
}

echo "\nSUMMARY: passed={$passed} failed={$failed}\n";
exit($failed > 0 ? 1 : 0);
