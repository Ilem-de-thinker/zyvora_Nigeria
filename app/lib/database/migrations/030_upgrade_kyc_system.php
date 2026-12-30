<?php
declare(strict_types=1);

/**
 * Purpose: Migration 030 — upgrade kyc_submissions for full 4-step merchant verification with
 *          AES-256-GCM encrypted NIN fields, multi-document private paths, consent, checklist,
 *          and seed require_cac_for_payments + kyc_retention_days in platform_settings.
 * Inputs: $pdo (PDO) SQLite connection.
 * Outputs: Rebuilt kyc_submissions table (preserving existing rows) + seeded settings.
 * Security notes: Idempotent check avoids double rebuild; never stores plaintext NIN in new columns.
 */

return static function (PDO $pdo): void {
    $cols = $pdo->query('PRAGMA table_info("kyc_submissions")')?->fetchAll() ?: [];
    $colNames = array_map(static fn ($r): string => (string) ($r['name'] ?? ''), $cols);

    if (!in_array('nin_ciphertext', $colNames, true)) {
        $startedTx = false;
        $pdo->exec('PRAGMA foreign_keys = OFF');
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $startedTx = true;
        }
        try {
            $pdo->exec(
                "CREATE TABLE kyc_submissions_new (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    business_id INTEGER NOT NULL,
                    document_type TEXT NOT NULL DEFAULT 'nin',
                    document_path TEXT NOT NULL DEFAULT '',
                    id_number TEXT NULL,
                    nin_ciphertext TEXT NULL,
                    nin_iv TEXT NULL,
                    nin_tag TEXT NULL,
                    nin_hmac TEXT NULL,
                    nin_last3 TEXT NULL,
                    full_name TEXT NULL,
                    dob TEXT NULL,
                    phone TEXT NULL,
                    residential_address TEXT NULL,
                    business_type TEXT NOT NULL DEFAULT 'individual',
                    business_name TEXT NULL,
                    cac_number TEXT NULL,
                    business_address TEXT NULL,
                    nin_doc_path TEXT NULL,
                    selfie_doc_path TEXT NULL,
                    cac_doc_path TEXT NULL,
                    payout_bank_code TEXT NULL,
                    payout_bank_name TEXT NULL,
                    payout_account_last4 TEXT NULL,
                    payout_account_name TEXT NULL,
                    current_step INTEGER NOT NULL DEFAULT 1,
                    consent_at TEXT NULL,
                    resubmit_count INTEGER NOT NULL DEFAULT 0,
                    status TEXT NOT NULL DEFAULT 'in_progress' CHECK (status IN ('in_progress', 'pending', 'submitted', 'in_review', 'needs_more_info', 'approved', 'rejected', 'revoked')),
                    reviewer_note TEXT NULL,
                    decision_message TEXT NULL,
                    admin_checklist_json TEXT NULL,
                    reviewed_by INTEGER NULL,
                    reviewed_at TEXT NULL,
                    submitted_at TEXT NULL,
                    created_at TEXT NOT NULL,
                    updated_at TEXT NOT NULL,
                    FOREIGN KEY (business_id) REFERENCES businesses (id) ON DELETE CASCADE,
                    FOREIGN KEY (reviewed_by) REFERENCES users (id) ON DELETE SET NULL
                )"
            );

            $pdo->exec(
                "INSERT INTO kyc_submissions_new (
                    id, business_id, document_type, document_path, id_number,
                    status, reviewer_note, reviewed_by, reviewed_at, created_at, updated_at,
                    submitted_at
                )
                SELECT
                    id, business_id, document_type, document_path, id_number,
                    CASE WHEN status = 'pending' THEN 'submitted' ELSE status END,
                    reviewer_note, reviewed_by, reviewed_at, created_at, updated_at,
                    created_at
                FROM kyc_submissions"
            );

            $pdo->exec('DROP TABLE kyc_submissions');
            $pdo->exec('ALTER TABLE kyc_submissions_new RENAME TO kyc_submissions');
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_kyc_business ON kyc_submissions (business_id, id DESC)');
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_kyc_status ON kyc_submissions (status, created_at ASC)');
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_kyc_nin_hmac ON kyc_submissions (nin_hmac)');
            if ($startedTx) {
                $pdo->commit();
            }
        } catch (Throwable $e) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $pdo->exec('PRAGMA foreign_keys = ON');
            throw $e;
        }
        $pdo->exec('PRAGMA foreign_keys = ON');
    }

    // Seed KYC platform settings safely (do not overwrite existing admin choices).
    $now = gmdate('c');
    $seed = $pdo->prepare(
        'INSERT OR IGNORE INTO platform_settings (setting_key, setting_value, updated_at) VALUES (:k, :v, :now)'
    );
    $seed->execute([':k' => 'require_cac_for_payments', ':v' => '1', ':now' => $now]);
    $seed->execute([':k' => 'kyc_retention_days', ':v' => '90', ':now' => $now]);

    // Ensure private data/kyc directory exists with restrictive permissions outside public/.
    $kycDir = dirname(__DIR__, 4) . '/data/kyc';
    if (!is_dir($kycDir)) {
        @mkdir($kycDir, 0700, true);
    }
};
