<?php
declare(strict_types=1);

/**
 * Purpose: Securely stream a merchant's private KYC document (nin, selfie, or cac) from data/kyc/ to an admin.
 * Inputs: $settings (array), $pdo (PDO), $params['id'], optional $params['kind'].
 * Outputs: Binary document stream with fixed Content-Type, nosniff, private no-store, or 403/404.
 * Security notes: Guarded strictly by require_admin(); checks basename + realpath prefix confinement inside data/kyc/ (and legacy storage/kyc/).
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    require_admin($pdo, $settings);

    $kycId = (int) ($params['id'] ?? 0);
    $kind = strtolower(trim((string) ($params['kind'] ?? 'nin')));
    $col = match ($kind) {
        'selfie' => 'selfie_doc_path',
        'cac' => 'cac_doc_path',
        default => 'nin_doc_path',
    };

    $stmt = $pdo->prepare("SELECT {$col}, document_path FROM kyc_submissions WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $kycId]);
    $row = $stmt->fetch();
    if (!is_array($row)) {
        http_response_code(404);
        echo 'Document not found.';
        return;
    }

    $relPath = trim((string) ($row[$col] ?? ''));
    if ($relPath === '' && $kind === 'nin') {
        $relPath = trim((string) ($row['document_path'] ?? ''));
    }
    if ($relPath === '') {
        http_response_code(404);
        echo 'Document not uploaded.';
        return;
    }

    $safeName = basename($relPath);
    $candidateDirs = [
        (string) ($settings['paths']['kyc'] ?? dirname(__DIR__, 3) . '/data/kyc'),
        (string) ($settings['paths']['storage'] . '/kyc'),
    ];

    $fullPath = false;
    foreach ($candidateDirs as $dir) {
        $baseDir = realpath($dir);
        if ($baseDir === false) {
            continue;
        }
        $check = realpath($baseDir . DIRECTORY_SEPARATOR . $safeName);
        if ($check !== false && str_starts_with($check, $baseDir . DIRECTORY_SEPARATOR) && is_file($check)) {
            $fullPath = $check;
            break;
        }
    }

    if ($fullPath === false) {
        http_response_code(404);
        echo 'Document file missing.';
        return;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) ($finfo->file($fullPath) ?: '');
    $fixedMime = match ($mime) {
        'image/jpeg' => 'image/jpeg',
        'image/png' => 'image/png',
        'application/pdf' => 'application/pdf',
        default => '',
    };
    if ($fixedMime === '') {
        http_response_code(403);
        echo 'Unsupported file type.';
        return;
    }

    header('Content-Type: ' . $fixedMime);
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: inline; filename="kyc-' . $kycId . '-' . preg_replace('/[^a-z]/', '', $kind) . '"');
    header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    readfile($fullPath);
};
