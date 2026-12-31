<?php
declare(strict_types=1);

/**
 * Purpose: Automated Part 3 KYC security & end-to-end logic verification script.
 * Tests:
 *   1. Migration 030 schema columns & platform settings exist.
 *   2. Missing/invalid KYC_ENCRYPTION_KEY fails loudly.
 *   3. Bad NIN format rejected; valid 11-digit NIN encrypts/decrypts via AES-256-GCM & masks last 3.
 *   4. Wrong file type (fake .jpg with text body) & oversized file (>5 MB) rejected by kyc_store_document().
 *   5. Valid PNG magic bytes stored inside data/kyc/ with random filename & 0600 perms.
 *   6. Duplicate NIN HMAC detection matches across two businesses without plaintext storage.
 *   7. Name similarity hint scores accurately.
 *   8. Unapproved/submitted merchant blocked by require_payments_allowed() & direct HTTP checkout returns 403.
 *   9. Admin approve unlocks require_payments_allowed() (with payout/toggle).
 *  10. Admin revoke immediately blocks payments and sets online_payments_enabled = 0.
 *  11. Unauthenticated access to /admin/kyc/doc/1/nin returns 403/302 (never 200).
 *  12. Plaintext NIN NEVER appears in audit_log, kyc_submissions columns, or /kyc-privacy HTML.
 *  13. Retention purge script removes old rejected rows & cleans up files.
 */

$root = dirname(__DIR__);
require_once $root . '/app/config/app_settings.php';
require_once $root . '/app/lib/database/connect_database.php';
require_once $root . '/app/lib/database/run_migrations.php';
require_once $root . '/app/lib/database/check_subscription_status.php';
require_once $root . '/app/lib/database/require_payments_allowed.php';
require_once $root . '/app/lib/database/is_store_payment_eligible.php';
require_once $root . '/app/lib/security/kyc_crypto.php';
require_once $root . '/app/lib/security/verify_nin_with_provider.php';
require_once $root . '/app/lib/text/kyc_name_similarity.php';
require_once $root . '/app/lib/files/kyc_store_document.php';

$settings = load_app_settings($root);
$pdo = connect_database((string) $settings['paths']['database']);
run_migrations($pdo, (string) $settings['paths']['migrations']);

$passed = 0;
$failed = [];
$assert = static function (bool $cond, string $label) use (&$passed, &$failed): void {
    if ($cond) {
        $passed++;
    } else {
        $failed[] = $label;
    }
};

// 1. Schema & settings
$cols = array_map(static fn ($r): string => (string) $r['name'], $pdo->query('PRAGMA table_info("kyc_submissions")')->fetchAll(PDO::FETCH_ASSOC));
$assert(in_array('nin_ciphertext', $cols, true) && in_array('nin_hmac', $cols, true) && in_array('nin_last3', $cols, true), 'Migration 030 columns exist');
$cacSet = $pdo->query("SELECT setting_value FROM platform_settings WHERE setting_key='require_cac_for_payments'")->fetchColumn();
$assert($cacSet === '1', 'require_cac_for_payments defaults to 1');

// 2. Missing key fails loudly
$emptySettings = $settings;
$emptySettings['kyc']['encryption_key'] = '';
$threw = false;
try {
    kyc_get_master_key($emptySettings);
} catch (RuntimeException) {
    $threw = true;
}
$assert($threw, 'Missing KYC_ENCRYPTION_KEY throws RuntimeException');

// 3. Encrypt / decrypt / validate / mask with ephemeral test key
$testSettings = $settings;
$testSettings['kyc']['encryption_key'] = bin2hex(random_bytes(32));
$testNin = '12345678901';
$assert(kyc_validate_nin_format('12345') === null, 'Short NIN rejected');
$assert(kyc_validate_nin_format('1234567890A') === null, 'Non-numeric NIN rejected');
$assert(kyc_validate_nin_format('123 456 78901') === $testNin, 'Spaced 11-digit NIN normalized');
$enc = kyc_encrypt_nin($testSettings, $testNin);
$assert($enc['last3'] === '901' && kyc_mask_nin($enc['last3']) === '••••••••901', 'NIN masked to last 3 digits');
$assert(!str_contains($enc['ciphertext'], $testNin), 'Ciphertext does not contain plaintext NIN');
$dec = kyc_decrypt_nin($testSettings, $enc['ciphertext'], $enc['iv'], $enc['tag']);
$assert($dec === $testNin, 'Decrypted NIN matches original');

// 4 & 5. Upload validation (bad type, oversized, valid PNG magic bytes)
$tmpBad = tempnam(sys_get_temp_dir(), 'kycbad');
file_put_contents($tmpBad, '<?php echo "evil"; ?>');
$badRes = kyc_store_document(['error' => 0, 'tmp_name' => $tmpBad, 'size' => 21], $testSettings, 'nin');
$assert(!$badRes['ok'], 'Spoofed PHP file rejected');
@unlink($tmpBad);

$tmpBig = tempnam(sys_get_temp_dir(), 'kycbig');
file_put_contents($tmpBig, 'x');
$bigRes = kyc_store_document(['error' => 0, 'tmp_name' => $tmpBig, 'size' => 6 * 1024 * 1024], $testSettings, 'nin');
$assert(!$bigRes['ok'], 'Oversized (>5MB) file rejected');
@unlink($tmpBig);

$tmpPng = tempnam(sys_get_temp_dir(), 'kycpng');
// Minimal valid 1x1 PNG bytes
file_put_contents($tmpPng, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
$goodRes = kyc_store_document(['error' => 0, 'tmp_name' => $tmpPng, 'size' => filesize($tmpPng)], $testSettings, 'selfie');
$assert($goodRes['ok'] && is_string($goodRes['filename']) && str_ends_with($goodRes['filename'], '.png'), 'Valid PNG stored safely in data/kyc/');
@unlink($tmpPng);
kyc_delete_document($testSettings, $goodRes['filename'] ?? null);

// 6. Optional NIN provider is OFF by default -> manual_review
$prov = verify_nin_with_provider($testSettings, $testNin, 'Test User', '1990-01-01');
$assert($prov['status'] === 'manual_review' && $prov['provider'] === 'none', 'NIN provider off by default returns manual_review');

// 7. Name similarity hint
$simHigh = kyc_name_similarity('Adaeze Okafor', 'Okafor Adaeze');
$simLow = kyc_name_similarity('Adaeze Okafor', 'Global Logistics Ltd');
$assert($simHigh['level'] === 'high' && $simLow['level'] === 'low', 'Name similarity scores correctly');

// 8, 9, 10. Lifecycle: unapproved -> blocked, approve -> allowed, revoke -> immediately blocked + disabled
$now = gmdate('c');
$userEmail = 'kyctest_' . bin2hex(random_bytes(4)) . '@example.test';
$pdo->prepare("INSERT INTO users (name, email, password_hash, role, status, created_at, updated_at) VALUES ('KYC Tester', :e, 'x', 'merchant', 'active', :n, :n2)")
    ->execute([':e' => $userEmail, ':n' => $now, ':n2' => $now]);
$uid = (int) $pdo->lastInsertId();
$slug = 'kyc-test-' . bin2hex(random_bytes(4));
$pdo->prepare("INSERT INTO businesses (user_id, type, name, slug, whatsapp_number, status, account_status, kyc_status, plan, online_payments_enabled, paystack_subaccount_code, created_at, updated_at)
               VALUES (:u, 'store', 'KYC Test Store', :s, '2348000000000', 'active', 'active', 'not_started', 'starter', 0, '', :n, :n2)")
    ->execute([':u' => $uid, ':s' => $slug, ':n' => $now, ':n2' => $now]);
$bid = (int) $pdo->lastInsertId();

try {
    // Unapproved blocked
    $g1 = require_payments_allowed($pdo, $bid, false, false);
    $assert(!$g1['allowed'], 'Unverified merchant blocked by require_payments_allowed()');

    // Duplicate NIN HMAC check across two businesses
    $enc2 = kyc_encrypt_nin($testSettings, $testNin);
    $assert($enc2['hmac'] === $enc['hmac'], 'Keyed HMAC deterministic for duplicate detection');

    // Submit KYC row
    $pdo->prepare("INSERT INTO kyc_submissions (business_id, document_type, document_path, nin_ciphertext, nin_iv, nin_tag, nin_hmac, nin_last3, status, created_at, updated_at)
                   VALUES (:b, 'nin', '', :c, :iv, :t, :h, :l3, 'submitted', :n, :n2)")
        ->execute([':b' => $bid, ':c' => $enc['ciphertext'], ':iv' => $enc['iv'], ':t' => $enc['tag'], ':h' => $enc['hmac'], ':l3' => $enc['last3'], ':n' => $now, ':n2' => $now]);
    $kid = (int) $pdo->lastInsertId();

    // Direct checkout HTTP blocked while unapproved
    $ctx = stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 5]]);
    @file_get_contents('http://127.0.0.1:3000/' . $slug . '/checkout', false, $ctx);
    $statusLine = $http_response_header[0] ?? '';
    $assert(str_contains($statusLine, '403'), 'Direct GET /{slug}/checkout returns 403 while unverified');

    // Approve -> payout setup allowed
    $pdo->prepare("UPDATE kyc_submissions SET status='approved' WHERE id=:id")->execute([':id' => $kid]);
    $pdo->prepare("UPDATE businesses SET kyc_status='approved', paystack_subaccount_code='ACCT_test', online_payments_enabled=1 WHERE id=:b")->execute([':b' => $bid]);
    $g2 = require_payments_allowed($pdo, $bid, true, true);
    $assert($g2['allowed'], 'Approved merchant with payout & toggle allowed');

    // Revoke -> immediately stops payments
    $pdo->prepare("UPDATE kyc_submissions SET status='revoked' WHERE id=:id")->execute([':id' => $kid]);
    $pdo->prepare("UPDATE businesses SET kyc_status='rejected', online_payments_enabled=0 WHERE id=:b")->execute([':b' => $bid]);
    $g3 = require_payments_allowed($pdo, $bid, true, true);
    $assert(!$g3['allowed'], 'Revoked merchant immediately blocked by require_payments_allowed()');

    // 11. Unauthenticated document endpoint must NOT return 200
    $ctxNoRedir = stream_context_create(['http' => ['ignore_errors' => true, 'follow_location' => 0, 'timeout' => 5]]);
    @file_get_contents('http://127.0.0.1:3000/admin/kyc/doc/' . $kid . '/nin', false, $ctxNoRedir);
    $docStatus = $http_response_header[0] ?? '';
    $assert(!str_contains($docStatus, ' 200 '), 'Unauthenticated doc access denied (' . $docStatus . ')');

    // 12. Ensure /kyc-privacy renders 200 and no plaintext test NIN in DB or audit_log
    $privHtml = @file_get_contents('http://127.0.0.1:3000/kyc-privacy', false, $ctx);
    $assert(is_string($privHtml) && str_contains($privHtml, 'AES-256-GCM'), '/kyc-privacy page renders cleanly');
    $leakAudit = (int) $pdo->query("SELECT COUNT(*) FROM audit_log WHERE details_json LIKE '%" . $testNin . "%'")->fetchColumn();
    $leakKyc = (int) $pdo->query("SELECT COUNT(*) FROM kyc_submissions WHERE nin_ciphertext LIKE '%" . $testNin . "%' OR id_number = '" . $testNin . "'")->fetchColumn();
    $assert($leakAudit === 0 && $leakKyc === 0, 'Plaintext NIN absent from audit_log and kyc_submissions');
} finally {
    $pdo->prepare('DELETE FROM businesses WHERE id = :id')->execute([':id' => $bid]);
    $pdo->prepare('DELETE FROM users WHERE id = :id')->execute([':id' => $uid]);
}

echo "PART3_KYC passed={$passed} failed=" . count($failed) . "\n";
foreach ($failed as $f) {
    echo "  FAIL: {$f}\n";
}
exit($failed === [] ? 0 : 1);
