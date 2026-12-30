<?php
declare(strict_types=1);

/**
 * Purpose: Retention purge script deleting rejected, revoked, or abandoned in_progress KYC submissions
 *          and their private document files older than platform_settings.kyc_retention_days.
 * Usage: php scripts/purge_kyc.php
 */

$root = dirname(__DIR__);
require_once $root . '/app/lib/security/load_env.php';
require_once $root . '/app/config/app_settings.php';
require_once $root . '/app/lib/database/connect_database.php';
require_once $root . '/app/lib/files/kyc_store_document.php';

load_env($root);
$settings = load_app_settings($root);
$pdo = connect_database((string) $settings['paths']['database']);

$retStmt = $pdo->prepare("SELECT setting_value FROM platform_settings WHERE setting_key = 'kyc_retention_days' LIMIT 1");
$retStmt->execute();
$retentionDays = max(7, (int) ($retStmt->fetchColumn() ?: ($settings['kyc']['retention_days'] ?? 90)));
$cutoff = gmdate('c', time() - ($retentionDays * 86400));

$stmt = $pdo->prepare(
    "SELECT id, nin_doc_path, selfie_doc_path, cac_doc_path, document_path
     FROM kyc_submissions
     WHERE status IN ('rejected', 'revoked', 'in_progress') AND updated_at < :cutoff"
);
$stmt->execute([':cutoff' => $cutoff]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

$deleted = 0;
$delStmt = $pdo->prepare('DELETE FROM kyc_submissions WHERE id = :id');
foreach ($rows as $row) {
    foreach (['nin_doc_path', 'selfie_doc_path', 'cac_doc_path', 'document_path'] as $col) {
        kyc_delete_document($settings, isset($row[$col]) ? (string) $row[$col] : null);
    }
    $delStmt->execute([':id' => (int) $row['id']]);
    $deleted++;
}

echo "KYC_PURGE retention_days={$retentionDays} deleted={$deleted}\n";
